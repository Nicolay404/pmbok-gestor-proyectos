<?php

namespace App\Services;

use App\Data\CmiWidgetDefinition;
use App\Data\ResolvedWidget;
use App\Enums\UserRole;
use App\Models\DashboardDefault;
use App\Models\User;
use InvalidArgumentException;
use MongoDB\BSON\ObjectId;

/**
 * Resuelve y persiste la personalización de tableros por usuario (`users.dashboard_preferences`) y los diseños
 * predeterminados e indicadores obligatorios por rol (`dashboard_defaults`) (spec 010, ADR-007).
 */
class DashboardLayoutService
{
    public const int MAX_SAVED_VIEWS = 10;

    public function __construct(
        private readonly CmiWidgetCatalog $catalog,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Resuelve el layout final combinando catálogo, diseño por rol, indicadores obligatorios y preferencias del usuario.
     *
     * @return array{
     *     widgets: list<ResolvedWidget>,
     *     visible_definitions: list<CmiWidgetDefinition>,
     *     saved_views: list<array<string, mixed>>,
     *     active_view_id: string|null,
     *     active_filters: array<string, string>,
     *     mandatory_ids: list<string>
     * }
     */
    public function resolve(User $user, string $scope, ?string $savedViewId = null): array
    {
        $scope = $this->normalizeScope($scope);
        $catalogWidgets = $this->catalog->forScope($scope);
        $catalogById = $this->catalogIndex($scope);

        $default = $this->defaultFor($scope, $user->role);
        $mandatoryIds = array_values(array_intersect($default->mandatory_widget_ids ?? [], array_keys($catalogById)));

        $prefs = $this->preferencesForScope($user, $scope);
        /** @var list<array<string, mixed>> $savedViews */
        $savedViews = $prefs['saved_views'];
        $selectedView = $this->findSavedView($savedViews, $savedViewId);

        $baseOrder = $this->normalizeItems((array) ($default->layout ?? []), $catalogById);
        $userLayout = $selectedView !== null
            ? (array) ($selectedView['layout'] ?? [])
            : $prefs['layout'];

        $effectiveItems = $userLayout !== []
            ? $this->mergeWithFallback($this->normalizeItems($userLayout, $catalogById), $baseOrder, $catalogWidgets)
            : $this->mergeWithFallback($baseOrder, [], $catalogWidgets);

        $resolved = $this->buildResolvedWidgets($effectiveItems, $catalogById, $mandatoryIds);
        $visibleDefinitions = array_values(array_map(
            static fn (ResolvedWidget $w): CmiWidgetDefinition => $w->asDefinition(),
            array_filter($resolved, static fn (ResolvedWidget $w): bool => $w->visible),
        ));

        return [
            'widgets' => $resolved,
            'visible_definitions' => $visibleDefinitions,
            'saved_views' => $savedViews,
            'active_view_id' => $selectedView !== null ? (string) $selectedView['id'] : null,
            'active_filters' => $this->extractViewFilters($selectedView),
            'mandatory_ids' => $mandatoryIds,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $savedViews
     * @return array<string, mixed>|null
     */
    private function findSavedView(array $savedViews, ?string $savedViewId): ?array
    {
        if ($savedViewId === null || $savedViewId === '') {
            return null;
        }

        foreach ($savedViews as $view) {
            if ((string) ($view['id'] ?? '') === $savedViewId) {
                return $view;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $selectedView
     * @return array<string, string>
     */
    private function extractViewFilters(?array $selectedView): array
    {
        if ($selectedView === null || ! is_array($selectedView['filters'] ?? null)) {
            return [];
        }

        $filters = [];
        foreach ($selectedView['filters'] as $key => $val) {
            if (is_string($key) && is_string($val) && $val !== '') {
                $filters[$key] = $val;
            }
        }

        return $filters;
    }

    /**
     * @param  list<array{id: string, visible: bool, span: int, order: int}>  $items
     * @param  array<string, CmiWidgetDefinition>  $catalogById
     * @param  list<string>  $mandatoryIds
     * @return list<ResolvedWidget>
     */
    private function buildResolvedWidgets(array $items, array $catalogById, array $mandatoryIds): array
    {
        $resolved = [];
        foreach ($items as $index => $item) {
            $definition = $catalogById[$item['id']];
            $isMandatory = in_array($item['id'], $mandatoryIds, true);
            $resolved[] = new ResolvedWidget(
                definition: $definition,
                visible: $isMandatory ? true : (bool) $item['visible'],
                span: $this->validSpan((int) $item['span'], $definition->span),
                order: $index + 1,
                mandatory: $isMandatory,
            );
        }

        return $resolved;
    }

    /**
     * @param  list<array{id: string, visible: bool|int|string, span: int|string, order: int|string}>  $items
     */
    public function saveUserLayout(User $user, string $scope, array $items): void
    {
        $scope = $this->normalizeScope($scope);
        $catalogById = $this->catalogIndex($scope);
        $mandatoryIds = $this->defaultFor($scope, $user->role)->mandatory_widget_ids ?? [];
        $normalized = $this->normalizeItems($items, $catalogById);

        $this->assertMandatoryVisible($normalized, $mandatoryIds);

        $allPrefs = $this->allPreferences($user);
        $before = $allPrefs[$scope]['layout'] ?? [];
        $allPrefs[$scope]['layout'] = $normalized;

        $user->forceFill(['dashboard_preferences' => $allPrefs])->save();

        $this->audit->record('dashboard_preferences.updated', 'user', (string) $user->getKey(), ['scope' => $scope, 'layout' => $before], ['scope' => $scope, 'layout' => $normalized], $user);
    }

    public function resetUserLayout(User $user, string $scope): void
    {
        $scope = $this->normalizeScope($scope);
        $allPrefs = $this->allPreferences($user);
        $before = $allPrefs[$scope]['layout'] ?? [];
        $allPrefs[$scope]['layout'] = [];

        $user->forceFill(['dashboard_preferences' => $allPrefs])->save();

        $this->audit->record('dashboard_preferences.reset', 'user', (string) $user->getKey(), ['scope' => $scope, 'layout' => $before], ['scope' => $scope, 'layout' => []], $user);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<array{id: string, visible: bool|int|string, span: int|string, order: int|string}>  $items
     * @return array<string, mixed>
     */
    public function saveUserView(User $user, string $scope, string $name, array $filters, array $items): array
    {
        $scope = $this->normalizeScope($scope);
        $cleanName = trim($name);
        if ($cleanName === '') {
            throw new InvalidArgumentException('Escribe un nombre para la vista personalizada.');
        }

        $catalogById = $this->catalogIndex($scope);
        $mandatoryIds = $this->defaultFor($scope, $user->role)->mandatory_widget_ids ?? [];
        $normalized = $this->normalizeItems($items, $catalogById);
        $this->assertMandatoryVisible($normalized, $mandatoryIds);

        $allPrefs = $this->allPreferences($user);
        /** @var list<array<string, mixed>> $savedViews */
        $savedViews = $allPrefs[$scope]['saved_views'];

        if (count($savedViews) >= self::MAX_SAVED_VIEWS) {
            throw new InvalidArgumentException('Has alcanzado el máximo de '.self::MAX_SAVED_VIEWS.' vistas guardadas para este tablero.');
        }

        $lowerName = mb_strtolower($cleanName);
        foreach ($savedViews as $existing) {
            if (mb_strtolower((string) ($existing['name'] ?? '')) === $lowerName) {
                throw new InvalidArgumentException('Ya existe una vista guardada con ese nombre en este tablero.');
            }
        }

        $cleanFilters = [];
        $allowedFilterKeys = $scope === 'portfolio'
            ? ['salud', 'fase', 'gerente', 'corte', 'orden']
            : ['corte', 'desde', 'hasta', 'perspectiva'];

        foreach ($allowedFilterKeys as $key) {
            $val = $filters[$key] ?? null;
            if (is_string($val) && trim($val) !== '') {
                $cleanFilters[$key] = trim($val);
            }
        }

        $view = [
            'id' => (string) new ObjectId,
            'name' => $cleanName,
            'filters' => $cleanFilters,
            'layout' => $normalized,
            'created_at' => now()->toIso8601String(),
        ];

        $savedViews[] = $view;
        $allPrefs[$scope]['saved_views'] = $savedViews;
        $allPrefs[$scope]['layout'] = $normalized;

        $user->forceFill(['dashboard_preferences' => $allPrefs])->save();

        $this->audit->record('dashboard_view.saved', 'user', (string) $user->getKey(), null, [
            'scope' => $scope,
            'view_id' => $view['id'],
            'name' => $cleanName,
            'filters' => $cleanFilters,
        ], $user);

        return $view;
    }

    public function deleteUserView(User $user, string $scope, string $viewId): void
    {
        $scope = $this->normalizeScope($scope);
        $allPrefs = $this->allPreferences($user);
        /** @var list<array<string, mixed>> $savedViews */
        $savedViews = $allPrefs[$scope]['saved_views'];

        $removed = null;
        $remaining = [];
        foreach ($savedViews as $view) {
            if ((string) ($view['id'] ?? '') === $viewId) {
                $removed = $view;

                continue;
            }
            $remaining[] = $view;
        }

        $allPrefs[$scope]['saved_views'] = $remaining;
        $user->forceFill(['dashboard_preferences' => $allPrefs])->save();

        if ($removed !== null) {
            $this->audit->record('dashboard_view.deleted', 'user', (string) $user->getKey(), [
                'scope' => $scope,
                'view_id' => $viewId,
                'name' => $removed['name'] ?? '',
            ], null, $user);
        }
    }

    public function defaultFor(string $scope, UserRole $role): DashboardDefault
    {
        $scope = $this->normalizeScope($scope);
        $stored = DashboardDefault::query()
            ->where('scope', $scope)
            ->where('role', $role->value)
            ->first();

        if ($stored instanceof DashboardDefault) {
            return $stored;
        }

        $layout = array_map(
            static fn (CmiWidgetDefinition $w): array => [
                'id' => $w->id,
                'visible' => true,
                'span' => $w->span,
                'order' => $w->order,
            ],
            $this->catalog->forScope($scope),
        );

        return new DashboardDefault([
            'scope' => $scope,
            'role' => $role->value,
            'layout' => $layout,
            'mandatory_widget_ids' => [],
        ]);
    }

    /**
     * @param  list<array{id: string, visible: bool|int|string, span: int|string, order: int|string}>  $items
     * @param  list<string>  $mandatoryIds
     */
    public function saveRoleDefault(string $scope, UserRole $role, array $items, array $mandatoryIds, User $actor): DashboardDefault
    {
        $scope = $this->normalizeScope($scope);
        if ($scope === 'portfolio' && $role !== UserRole::Superadmin) {
            throw new InvalidArgumentException('Solo el rol Superadmin tiene acceso al tablero de portafolio.');
        }

        $catalogWidgets = $this->catalog->forScope($scope);
        $catalogById = $this->catalogIndex($scope);
        $cleanMandatory = array_values(array_unique(array_intersect($mandatoryIds, array_keys($catalogById))));
        $normalized = $this->mergeWithFallback($this->normalizeItems($items, $catalogById), [], $catalogWidgets);

        foreach ($normalized as &$item) {
            if (in_array($item['id'], $cleanMandatory, true)) {
                $item['visible'] = true;
            }
        }
        unset($item);

        $previous = $this->defaultFor($scope, $role);
        $before = [
            'layout' => $previous->layout,
            'mandatory_widget_ids' => $previous->mandatory_widget_ids,
        ];

        $saved = DashboardDefault::query()->updateOrCreate(
            ['scope' => $scope, 'role' => $role->value],
            [
                'layout' => $normalized,
                'mandatory_widget_ids' => $cleanMandatory,
                'updated_by' => (string) $actor->getKey(),
            ],
        );

        $this->audit->record('dashboard_default.updated', 'dashboard_default', "{$scope}:{$role->value}", $before, [
            'layout' => $normalized,
            'mandatory_widget_ids' => $cleanMandatory,
        ], $actor);

        return $saved;
    }

    private function normalizeScope(string $scope): string
    {
        if (! in_array($scope, ['project', 'portfolio'], true)) {
            throw new InvalidArgumentException("El alcance de tablero '{$scope}' no es válido.");
        }

        return $scope;
    }

    /**
     * @return array<string, CmiWidgetDefinition>
     */
    private function catalogIndex(string $scope): array
    {
        $index = [];
        foreach ($this->catalog->forScope($scope) as $widget) {
            $index[$widget->id] = $widget;
        }

        return $index;
    }

    /**
     * @param  array<int, mixed>  $items
     * @param  array<string, CmiWidgetDefinition>  $catalogById
     * @return list<array{id: string, visible: bool, span: int, order: int}>
     */
    private function normalizeItems(array $items, array $catalogById): array
    {
        $clean = [];
        $seen = [];

        foreach ($items as $index => $raw) {
            if (! is_array($raw)) {
                continue;
            }

            $id = (string) ($raw['id'] ?? '');
            if ($id === '' || ! isset($catalogById[$id]) || isset($seen[$id])) {
                continue;
            }

            $seen[$id] = true;
            $clean[] = [
                'id' => $id,
                'visible' => filter_var($raw['visible'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'span' => $this->validSpan((int) ($raw['span'] ?? $catalogById[$id]->span), $catalogById[$id]->span),
                'order' => max(1, (int) ($raw['order'] ?? ($index + 1))),
            ];
        }

        usort($clean, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        foreach ($clean as $i => &$row) {
            $row['order'] = $i + 1;
        }
        unset($row);

        return $clean;
    }

    /**
     * @param  list<array{id: string, visible: bool, span: int, order: int}>  $primary
     * @param  list<array{id: string, visible: bool, span: int, order: int}>  $fallback
     * @param  list<CmiWidgetDefinition>  $catalogWidgets
     * @return list<array{id: string, visible: bool, span: int, order: int}>
     */
    private function mergeWithFallback(array $primary, array $fallback, array $catalogWidgets): array
    {
        $merged = [];
        $seen = [];

        foreach ([$primary, $fallback] as $list) {
            foreach ($list as $item) {
                if (isset($seen[$item['id']])) {
                    continue;
                }
                $seen[$item['id']] = true;
                $merged[] = $item;
            }
        }

        foreach ($catalogWidgets as $widget) {
            if (isset($seen[$widget->id])) {
                continue;
            }
            $seen[$widget->id] = true;
            $merged[] = [
                'id' => $widget->id,
                'visible' => true,
                'span' => $widget->span,
                'order' => count($merged) + 1,
            ];
        }

        return $merged;
    }

    /**
     * @param  list<array{id: string, visible: bool, span: int, order: int}>  $items
     * @param  list<string>  $mandatoryIds
     */
    private function assertMandatoryVisible(array $items, array $mandatoryIds): void
    {
        foreach ($items as $item) {
            if (in_array($item['id'], $mandatoryIds, true) && ! $item['visible']) {
                throw new InvalidArgumentException("El indicador '{$item['id']}' es obligatorio para tu rol y no puede ocultarse.");
            }
        }
    }

    private function validSpan(int $span, int $default): int
    {
        return in_array($span, [1, 2, 4], true) ? $span : $default;
    }

    /**
     * @return array{project: array{layout: list<mixed>, saved_views: list<mixed>}, portfolio: array{layout: list<mixed>, saved_views: list<mixed>}}
     */
    private function allPreferences(User $user): array
    {
        $raw = is_array($user->dashboard_preferences) ? $user->dashboard_preferences : [];

        return [
            'project' => [
                'layout' => array_values((array) ($raw['project']['layout'] ?? [])),
                'saved_views' => array_values((array) ($raw['project']['saved_views'] ?? [])),
            ],
            'portfolio' => [
                'layout' => array_values((array) ($raw['portfolio']['layout'] ?? [])),
                'saved_views' => array_values((array) ($raw['portfolio']['saved_views'] ?? [])),
            ],
        ];
    }

    /**
     * @return array{layout: list<mixed>, saved_views: list<mixed>}
     */
    private function preferencesForScope(User $user, string $scope): array
    {
        return $this->allPreferences($user)[$scope];
    }
}
