<?php

namespace App\Services\Monitoring;

use App\Enums\BaselineKind;
use App\Enums\BudgetCategory;
use App\Enums\ScopeItemKind;
use App\Exceptions\Monitoring\InvalidChangeProposal;
use App\Exceptions\Planning\InvalidSchedule;
use App\Models\ProjectPlan;
use App\Services\Planning\ScheduleRules;
use App\Services\Planning\ScopeTree;
use Illuminate\Support\Carbon;
use MongoDB\BSON\ObjectId;

/**
 * Valida y aplica una modificación estructurada de solicitud de cambio sobre un ProjectPlan congelado
 * (spec 008, research R3, ADR-006). No escribe en base de datos; devuelve los campos actualizados.
 */
class BaselineChangeApplier
{
    /**
     * Calcula los campos modificados de `$plan` para un tipo de línea base concreto.
     *
     * @param  array<string, mixed>  $change
     * @return array<string, mixed> Campos a escribir en `project_plans`.
     *
     * @throws InvalidChangeProposal
     */
    public function apply(ProjectPlan $plan, BaselineKind $kind, array $change): array
    {
        return match ($kind) {
            BaselineKind::Scope => $this->applyScope($plan, $change),
            BaselineKind::Schedule => $this->applySchedule($plan, $change),
            BaselineKind::Cost => $this->applyCost($plan, $change),
        };
    }

    /**
     * @param  array<string, mixed>  $change
     * @return array<string, mixed>
     */
    private function applyScope(ProjectPlan $plan, array $change): array
    {
        $action = (string) ($change['action'] ?? '');

        return match ($action) {
            'add_item' => ['scope_items' => $this->addScopeItem($plan, $change)],
            'update_item' => ['scope_items' => $this->updateScopeItem($plan, $change)],
            'update_statement' => ['scope_statement' => $this->updateScopeStatement($change)],
            default => throw new InvalidChangeProposal('Acción de cambio de alcance no reconocida.'),
        };
    }

    /**
     * @param  array<string, mixed>  $change
     * @return list<array<string, mixed>>
     */
    private function addScopeItem(ProjectPlan $plan, array $change): array
    {
        $kind = ScopeItemKind::tryFrom((string) ($change['kind'] ?? ''));
        if ($kind === null || $plan->approach === null || ! $plan->approach->allowsKind($kind)) {
            throw new InvalidChangeProposal('El tipo de elemento de alcance no es compatible con el enfoque del proyecto.');
        }

        $name = trim((string) ($change['name'] ?? ''));
        if ($name === '') {
            throw new InvalidChangeProposal('El nuevo elemento de alcance requiere un nombre.');
        }

        $item = [
            'id' => (string) ($change['id'] ?? new ObjectId),
            'kind' => $kind->value,
            'parent_id' => $kind === ScopeItemKind::Wbs ? $this->nullableText($change['parent_id'] ?? null) : null,
            'position' => 0,
            'name' => $name,
            'description' => $this->nullableText($change['description'] ?? null),
            'acceptance_criterion' => $kind === ScopeItemKind::Backlog ? $this->nullableText($change['acceptance_criterion'] ?? null) : null,
            'estimate' => $kind === ScopeItemKind::Backlog && isset($change['estimate']) && $change['estimate'] !== '' ? (int) $change['estimate'] : null,
        ];

        return ScopeTree::add($plan->scope_items, $item);
    }

    /**
     * @param  array<string, mixed>  $change
     * @return list<array<string, mixed>>
     */
    private function updateScopeItem(ProjectPlan $plan, array $change): array
    {
        $itemId = (string) ($change['item_id'] ?? '');
        $existing = ScopeTree::find($plan->scope_items, $itemId);
        if ($existing === null) {
            throw new InvalidChangeProposal('El elemento de alcance indicado no existe en el plan vigente.');
        }

        $name = trim((string) ($change['name'] ?? $existing['name']));
        if ($name === '') {
            throw new InvalidChangeProposal('El nombre del elemento de alcance no puede quedar vacío.');
        }

        $updated = array_merge($existing, [
            'name' => $name,
            'description' => array_key_exists('description', $change)
                ? $this->nullableText($change['description'])
                : ($existing['description'] ?? null),
        ]);

        return array_map(
            static fn (array $item): array => $item['id'] === $itemId ? $updated : $item,
            $plan->scope_items,
        );
    }

    /**
     * @param  array<string, mixed>  $change
     * @return array{included: string|null, excluded: string|null}
     */
    private function updateScopeStatement(array $change): array
    {
        $included = $this->nullableText($change['included'] ?? null);
        if ($included === null) {
            throw new InvalidChangeProposal('La declaración de alcance debe indicar lo que incluye el proyecto.');
        }

        return [
            'included' => $included,
            'excluded' => $this->nullableText($change['excluded'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $change
     * @return array<string, mixed>
     */
    private function applySchedule(ProjectPlan $plan, array $change): array
    {
        $action = (string) ($change['action'] ?? '');

        return match ($action) {
            'add_activity' => ['activities' => $this->addActivity($plan, $change)],
            'update_activity' => ['activities' => $this->updateActivity($plan, $change)],
            default => throw new InvalidChangeProposal('Acción de cambio de cronograma no reconocida.'),
        };
    }

    /**
     * @param  array<string, mixed>  $change
     * @return list<array<string, mixed>>
     */
    private function addActivity(ProjectPlan $plan, array $change): array
    {
        $name = trim((string) ($change['name'] ?? ''));
        if ($name === '' || empty($change['start'])) {
            throw new InvalidChangeProposal('La nueva actividad requiere nombre y fecha de inicio.');
        }

        $milestone = filter_var($change['is_milestone'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $start = Carbon::parse((string) $change['start'])->startOfDay();
        $end = $milestone || empty($change['end']) ? $start->copy() : Carbon::parse((string) $change['end'])->startOfDay();

        $scopeId = $this->nullableText($change['scope_item_id'] ?? null);
        if ($scopeId !== null && ScopeTree::find($plan->scope_items, $scopeId) === null) {
            throw new InvalidChangeProposal('El elemento de alcance vinculado a la actividad no existe.');
        }

        $candidate = [
            'id' => (string) ($change['id'] ?? new ObjectId),
            'name' => $name,
            'is_milestone' => $milestone,
            'start' => $start,
            'end' => $end,
            'scope_item_id' => $scopeId,
            'predecessor_ids' => array_values(array_map('strval', (array) ($change['predecessor_ids'] ?? []))),
            'order' => 0,
        ];

        $rows = $plan->activityRows();
        $this->validateScheduleRow($rows, $candidate);
        $rows[] = $candidate;

        return $this->storeSortedActivities($rows);
    }

    /**
     * @param  array<string, mixed>  $change
     * @return list<array<string, mixed>>
     */
    private function updateActivity(ProjectPlan $plan, array $change): array
    {
        $activityId = (string) ($change['activity_id'] ?? '');
        $rows = $plan->activityRows();
        $current = null;
        foreach ($rows as $row) {
            if ($row['id'] === $activityId) {
                $current = $row;
                break;
            }
        }

        if ($current === null) {
            throw new InvalidChangeProposal('La actividad indicada no existe en el cronograma vigente.');
        }

        $milestone = array_key_exists('is_milestone', $change)
            ? filter_var($change['is_milestone'], FILTER_VALIDATE_BOOLEAN)
            : (bool) ($current['is_milestone'] ?? false);

        $start = isset($change['start']) && $change['start'] !== ''
            ? Carbon::parse((string) $change['start'])->startOfDay()
            : $current['start'];

        if ($milestone) {
            $end = $start->copy();
        } elseif (isset($change['end']) && $change['end'] !== '') {
            $end = Carbon::parse((string) $change['end'])->startOfDay();
        } else {
            $end = $current['end'];
        }

        $candidate = array_merge($current, [
            'name' => trim((string) ($change['name'] ?? $current['name'])),
            'is_milestone' => $milestone,
            'start' => $start,
            'end' => $end,
            'predecessor_ids' => array_key_exists('predecessor_ids', $change)
                ? array_values(array_map('strval', (array) $change['predecessor_ids']))
                : $current['predecessor_ids'],
        ]);

        $others = array_values(array_filter($rows, static fn (array $row): bool => $row['id'] !== $activityId));
        $this->validateScheduleRow($others, $candidate);

        $updatedRows = array_map(
            static fn (array $row): array => $row['id'] === $activityId ? $candidate : $row,
            $rows,
        );

        return $this->storeSortedActivities($updatedRows);
    }

    /**
     * @param  array<string, mixed>  $change
     * @return array<string, mixed>
     */
    private function applyCost(ProjectPlan $plan, array $change): array
    {
        $action = (string) ($change['action'] ?? '');

        return match ($action) {
            'add_line' => ['budget_lines' => $this->addBudgetLine($plan, $change)],
            'update_line' => ['budget_lines' => $this->updateBudgetLine($plan, $change)],
            default => throw new InvalidChangeProposal('Acción de cambio de costo no reconocida.'),
        };
    }

    /**
     * @param  array<string, mixed>  $change
     * @return list<array<string, mixed>>
     */
    private function addBudgetLine(ProjectPlan $plan, array $change): array
    {
        $activityId = (string) ($change['activity_id'] ?? '');
        if (! collect($plan->activities)->contains('id', $activityId)) {
            throw new InvalidChangeProposal('La actividad elegida para la nueva partida no existe en el cronograma.');
        }

        $category = BudgetCategory::tryFrom((string) ($change['category'] ?? ''));
        $description = trim((string) ($change['description'] ?? ''));
        $amountCents = (int) ($change['amount_cents'] ?? 0);

        if ($category === null || $description === '' || $amountCents <= 0) {
            throw new InvalidChangeProposal('La nueva partida presupuestaria requiere categoría, descripción y monto mayor que cero.');
        }

        return [...$plan->budget_lines, [
            'id' => (string) ($change['id'] ?? new ObjectId),
            'activity_id' => $activityId,
            'category' => $category->value,
            'description' => $description,
            'amount_cents' => $amountCents,
        ]];
    }

    /**
     * @param  array<string, mixed>  $change
     * @return list<array<string, mixed>>
     */
    private function updateBudgetLine(ProjectPlan $plan, array $change): array
    {
        $lineId = (string) ($change['line_id'] ?? '');
        $amountCents = (int) ($change['amount_cents'] ?? 0);

        if ($amountCents <= 0) {
            throw new InvalidChangeProposal('El monto actualizado de la partida debe ser mayor que cero.');
        }

        $found = false;
        $updatedLines = [];

        foreach ($plan->budget_lines as $line) {
            if ($line['id'] === $lineId) {
                $found = true;
                $category = isset($change['category']) && $change['category'] !== ''
                    ? BudgetCategory::tryFrom((string) $change['category'])
                    : BudgetCategory::tryFrom((string) $line['category']);

                if ($category === null) {
                    throw new InvalidChangeProposal('La categoría de presupuesto seleccionada no es válida.');
                }

                $line = array_merge($line, [
                    'category' => $category->value,
                    'description' => trim((string) ($change['description'] ?? $line['description'])),
                    'amount_cents' => $amountCents,
                ]);
            }

            $updatedLines[] = $line;
        }

        if (! $found) {
            throw new InvalidChangeProposal('La partida presupuestaria indicada no existe en el presupuesto vigente.');
        }

        return $updatedLines;
    }

    /**
     * @param  list<array<string, mixed>>  $others
     * @param  array<string, mixed>  $candidate
     */
    private function validateScheduleRow(array $others, array $candidate): void
    {
        try {
            ScheduleRules::validate($others, $candidate);
        } catch (InvalidSchedule $exception) {
            throw new InvalidChangeProposal($exception->getMessage());
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function storeSortedActivities(array $rows): array
    {
        usort(
            $rows,
            static fn (array $a, array $b): int => [$a['start']->getTimestamp(), $a['end']->getTimestamp(), (int) $a['order']]
                <=> [$b['start']->getTimestamp(), $b['end']->getTimestamp(), (int) $b['order']],
        );

        foreach ($rows as $index => $row) {
            $rows[$index]['order'] = $index + 1;
        }

        return ProjectPlan::storeActivities($rows);
    }

    private function nullableText(mixed $value): ?string
    {
        $text = is_string($value) ? trim($value) : '';

        return $text === '' ? null : $text;
    }
}
