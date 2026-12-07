<?php

namespace App\Services;

use App\Enums\ScopeItemKind;
use App\Exceptions\Planning\PlanItemNotFound;
use App\Exceptions\Planning\ScopeItemInUse;
use App\Exceptions\Planning\ScopeKindNotAllowed;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\QualityCriterion;
use App\Models\RaciAssignment;
use App\Models\User;
use App\Services\Planning\ScopeTree;
use MongoDB\BSON\ObjectId;

/**
 * Alcance del proyecto (FR-002 a FR-006): declaración de alcance, EDT y backlog. Cada cambio reescribe la lista de
 * elementos con una escritura condicional por versión (research R2), se audita y sincroniza los entregables.
 */
class ScopeService
{
    public function __construct(
        private readonly PlanningService $planning,
        private readonly AuditLogger $audit,
        private readonly PlanningDeliverableSync $sync,
    ) {}

    /**
     * Guarda lo que incluye y lo que excluye el proyecto (FR-005).
     */
    public function saveStatement(Project $project, int $version, ?string $included, ?string $excluded, User $actor): ProjectPlan
    {
        [$plan, $expected] = $this->planning->planForWrite($project, $version, $actor);
        $before = $plan->scope_statement;

        $updated = $this->planning->commit($plan, $expected, [
            'scope_statement' => ['included' => $this->blank($included), 'excluded' => $this->blank($excluded)],
        ], $actor);

        $this->audit->record('plan.scope_statement_saved', 'project_plan', (string) $updated->getKey(), $before, $updated->scope_statement, $actor);
        $this->sync->sync($project, $actor);

        return $updated;
    }

    /**
     * Crea un elemento de la EDT o del backlog al final de sus hermanos. El enfoque decide qué tipo se admite.
     *
     * @param  array<string, mixed>  $data  `kind`, `parent_id`, `name`, `description`, `acceptance_criterion` y `estimate`.
     *
     * @throws ScopeKindNotAllowed
     */
    public function addItem(Project $project, int $version, array $data, User $actor): ProjectPlan
    {
        [$plan, $expected] = $this->planning->planForWrite($project, $version, $actor);
        $kind = ScopeItemKind::from((string) $data['kind']);
        $this->assertKindAllowed($plan, $kind);

        $item = $this->build((string) new ObjectId, $kind, $data);
        $items = ScopeTree::add($plan->scope_items, $item);

        $updated = $this->planning->commit($plan, $expected, ['scope_items' => $items], $actor);

        $this->audit->record('scope_item.created', 'project_plan', (string) $updated->getKey(), null, $this->auditView($items, (string) $item['id']), $actor);
        $this->sync->sync($project, $actor);

        return $updated;
    }

    /**
     * Edita nombre, descripción, criterio y estimación. El tipo y la posición no cambian.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateItem(Project $project, int $version, string $itemId, array $data, User $actor): ProjectPlan
    {
        [$plan, $expected] = $this->planning->planForWrite($project, $version, $actor);
        $current = ScopeTree::find($plan->scope_items, $itemId) ?? throw new PlanItemNotFound;
        $before = $this->auditView($plan->scope_items, $itemId);

        $changed = $this->build($itemId, ScopeItemKind::from((string) $current['kind']), $data) + [];
        $changed['parent_id'] = $current['parent_id'] ?? null;
        $changed['position'] = $current['position'];

        $items = array_map(static fn (array $item): array => $item['id'] === $itemId ? $changed : $item, $plan->scope_items);
        $updated = $this->planning->commit($plan, $expected, ['scope_items' => $items], $actor);

        $this->audit->record('scope_item.updated', 'project_plan', (string) $updated->getKey(), $before, $this->auditView($items, $itemId), $actor);
        $this->sync->sync($project, $actor);

        return $updated;
    }

    /**
     * Sube o baja un elemento entre sus hermanos (`up` o `down`).
     */
    public function shiftItem(Project $project, int $version, string $itemId, string $direction, User $actor): ProjectPlan
    {
        return $this->rearrange($project, $version, $itemId, $actor, static fn (array $items): array => ScopeTree::shift($items, $itemId, $direction));
    }

    /**
     * Cambia de padre un elemento de la EDT; `null` lo lleva a la raíz.
     */
    public function moveItem(Project $project, int $version, string $itemId, ?string $parentId, User $actor): ProjectPlan
    {
        return $this->rearrange($project, $version, $itemId, $actor, static fn (array $items): array => ScopeTree::move($items, $itemId, $parentId));
    }

    /**
     * Elimina un elemento que no tenga hijos ni actividades asociadas (FR-006).
     *
     * @throws ScopeItemInUse
     */
    public function deleteItem(Project $project, int $version, string $itemId, User $actor): ProjectPlan
    {
        [$plan, $expected] = $this->planning->planForWrite($project, $version, $actor);
        $current = ScopeTree::find($plan->scope_items, $itemId) ?? throw new PlanItemNotFound;

        $using = array_values(array_filter(
            $plan->activities,
            static fn (array $activity): bool => ($activity['scope_item_id'] ?? null) === $itemId,
        ));

        if ($using !== []) {
            $names = implode(', ', array_map(static fn (array $activity): string => "«{$activity['name']}»", $using));

            throw new ScopeItemInUse("No se puede eliminar «{$current['name']}»: lo usan estas actividades del cronograma: {$names}.");
        }

        $before = $this->auditView($plan->scope_items, $itemId);
        $items = ScopeTree::remove($plan->scope_items, $itemId);
        $updated = $this->planning->commit($plan, $expected, ['scope_items' => $items], $actor);

        $this->audit->record('scope_item.deleted', 'project_plan', (string) $updated->getKey(), $before, null, $actor);
        RaciAssignment::query()->where('project_id', $project->getProjectId())->where('scope_item_id', $itemId)->delete();
        QualityCriterion::query()->where('project_id', $project->getProjectId())->where('scope_item_id', $itemId)->update(['scope_item_id' => null]);
        $this->sync->sync($project, $actor);

        return $updated;
    }

    /**
     * @param  callable(list<array<string, mixed>>): list<array<string, mixed>>  $change
     */
    private function rearrange(Project $project, int $version, string $itemId, User $actor, callable $change): ProjectPlan
    {
        [$plan, $expected] = $this->planning->planForWrite($project, $version, $actor);
        ScopeTree::find($plan->scope_items, $itemId) ?? throw new PlanItemNotFound;
        $before = $this->positionView($plan->scope_items, $itemId);

        $items = $change($plan->scope_items);
        $updated = $this->planning->commit($plan, $expected, ['scope_items' => $items], $actor);

        $this->audit->record('scope_item.moved', 'project_plan', (string) $updated->getKey(), $before, $this->positionView($items, $itemId), $actor);
        $this->sync->sync($project, $actor);

        return $updated;
    }

    /**
     * @throws ScopeKindNotAllowed
     */
    private function assertKindAllowed(ProjectPlan $plan, ScopeItemKind $kind): void
    {
        if ($plan->approach === null) {
            throw new ScopeKindNotAllowed('Elige primero el enfoque de desarrollo: define si el alcance se describe con una EDT, con un backlog o con ambos.');
        }

        if (! $plan->approach->allowsKind($kind)) {
            $needed = $kind === ScopeItemKind::Wbs ? 'EDT' : 'backlog';

            throw new ScopeKindNotAllowed("El enfoque {$plan->approach->label()} no admite elementos de {$needed}. Cambia el enfoque para usarlos.");
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function build(string $id, ScopeItemKind $kind, array $data): array
    {
        $backlog = $kind === ScopeItemKind::Backlog;
        $estimate = $data['estimate'] ?? null;

        return [
            'id' => $id,
            'kind' => $kind->value,
            'parent_id' => $kind === ScopeItemKind::Wbs ? $this->blank($data['parent_id'] ?? null) : null,
            'position' => 0,
            'name' => trim((string) $data['name']),
            'description' => $this->blank($data['description'] ?? null),
            'acceptance_criterion' => $backlog ? $this->blank($data['acceptance_criterion'] ?? null) : null,
            'estimate' => $backlog && $estimate !== null && $estimate !== '' ? (int) $estimate : null,
        ];
    }

    private function blank(mixed $value): ?string
    {
        $text = is_string($value) ? trim($value) : '';

        return $text === '' ? null : $text;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function auditView(array $items, string $id): array
    {
        $item = ScopeTree::find($items, $id) ?? [];
        $codes = ScopeTree::codes($items);

        return $item + ['code' => $codes[$id] ?? null];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function positionView(array $items, string $id): array
    {
        $item = ScopeTree::find($items, $id) ?? [];

        return ['name' => $item['name'] ?? null, 'parent_id' => $item['parent_id'] ?? null, 'position' => $item['position'] ?? null];
    }
}
