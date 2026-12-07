<?php

namespace App\Services;

use App\Exceptions\Planning\ActivityInUse;
use App\Exceptions\Planning\InvalidSchedule;
use App\Exceptions\Planning\PlanItemNotFound;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\Planning\ScheduleRules;
use App\Services\Planning\ScopeTree;
use Illuminate\Support\Carbon;
use MongoDB\BSON\ObjectId;

/**
 * Cronograma del proyecto (FR-007 a FR-010): actividades, hitos y dependencias de fin a inicio. Cada cambio valida las
 * reglas de `ScheduleRules` y reescribe la lista con una escritura condicional por versión (research R2 y R7).
 */
class ScheduleService
{
    public function __construct(
        private readonly PlanningService $planning,
        private readonly AuditLogger $audit,
        private readonly PlanningDeliverableSync $sync,
    ) {}

    /**
     * @param  array<string, mixed>  $data  `name`, `is_milestone`, `start`, `end`, `scope_item_id` y `predecessor_ids`.
     *
     * @throws InvalidSchedule
     */
    public function addActivity(Project $project, int $version, array $data, User $actor): ProjectPlan
    {
        [$plan, $expected] = $this->planning->planForWrite($project, $version, $actor);

        $candidate = $this->build((string) new ObjectId, $data, $plan);
        $rows = $plan->activityRows();
        ScheduleRules::validate($rows, $candidate);

        $rows[] = $candidate;
        $updated = $this->planning->commit($plan, $expected, ['activities' => $this->store($rows)], $actor);

        $this->audit->record('activity.created', 'project_plan', (string) $updated->getKey(), null, $this->auditView($candidate), $actor);
        $this->sync->sync($project, $actor);

        return $updated;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidSchedule
     */
    public function updateActivity(Project $project, int $version, string $activityId, array $data, User $actor): ProjectPlan
    {
        [$plan, $expected] = $this->planning->planForWrite($project, $version, $actor);

        $rows = $plan->activityRows();
        $current = $this->find($rows, $activityId);
        $candidate = $this->build($activityId, $data, $plan);
        $others = array_values(array_filter($rows, static fn (array $row): bool => $row['id'] !== $activityId));
        ScheduleRules::validate($others, $candidate);

        $rows = array_map(static fn (array $row): array => $row['id'] === $activityId ? $candidate : $row, $rows);
        $updated = $this->planning->commit($plan, $expected, ['activities' => $this->store($rows)], $actor);

        $this->audit->record('activity.updated', 'project_plan', (string) $updated->getKey(), $this->auditView($current), $this->auditView($candidate), $actor);
        $this->sync->sync($project, $actor);

        return $updated;
    }

    /**
     * Elimina una actividad que no tenga partidas ni sucesoras (FR-013).
     *
     * @throws ActivityInUse
     */
    public function deleteActivity(Project $project, int $version, string $activityId, User $actor): ProjectPlan
    {
        [$plan, $expected] = $this->planning->planForWrite($project, $version, $actor);

        $rows = $plan->activityRows();
        $current = $this->find($rows, $activityId);

        $successors = ScheduleRules::successorsOf($rows, $activityId);
        if ($successors !== []) {
            $names = implode(', ', array_map(static fn (array $row): string => "«{$row['name']}»", $successors));

            throw new ActivityInUse("No se puede eliminar «{$current['name']}»: es predecesora de {$names}. Quita antes esa dependencia.");
        }

        $lines = array_values(array_filter($plan->budget_lines, static fn (array $line): bool => $line['activity_id'] === $activityId));
        if ($lines !== []) {
            $names = implode(', ', array_map(static fn (array $line): string => "«{$line['description']}»", $lines));

            throw new ActivityInUse("No se puede eliminar «{$current['name']}»: tiene partidas del presupuesto ({$names}). Reasígnalas o elimínalas antes.");
        }

        $rows = array_values(array_filter($rows, static fn (array $row): bool => $row['id'] !== $activityId));
        $updated = $this->planning->commit($plan, $expected, ['activities' => $this->store($rows)], $actor);

        $this->audit->record('activity.deleted', 'project_plan', (string) $updated->getKey(), $this->auditView($current), null, $actor);
        $this->sync->sync($project, $actor);

        return $updated;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws InvalidSchedule
     */
    private function build(string $id, array $data, ProjectPlan $plan): array
    {
        $milestone = filter_var($data['is_milestone'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $start = Carbon::parse((string) $data['start'])->startOfDay();
        $end = $milestone || empty($data['end']) ? $start->copy() : Carbon::parse((string) $data['end'])->startOfDay();

        $scopeId = isset($data['scope_item_id']) && $data['scope_item_id'] !== '' ? (string) $data['scope_item_id'] : null;
        if ($scopeId !== null && ScopeTree::find($plan->scope_items, $scopeId) === null) {
            throw new InvalidSchedule('El elemento de alcance elegido no existe en este proyecto.');
        }

        return [
            'id' => $id,
            'name' => trim((string) $data['name']),
            'is_milestone' => $milestone,
            'start' => $start,
            'end' => $end,
            'scope_item_id' => $scopeId,
            'predecessor_ids' => array_values(array_map('strval', (array) ($data['predecessor_ids'] ?? []))),
            'order' => 0,
        ];
    }

    /**
     * El orden de presentación sigue la fecha de inicio (data-model.md, `Activity.order`) y se renumera sin huecos.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function store(array $rows): array
    {
        usort($rows, static fn (array $a, array $b): int => [$a['start']->getTimestamp(), $a['end']->getTimestamp(), (int) $a['order']]
            <=> [$b['start']->getTimestamp(), $b['end']->getTimestamp(), (int) $b['order']]);

        foreach ($rows as $index => $row) {
            $rows[$index]['order'] = $index + 1;
        }

        return ProjectPlan::storeActivities($rows);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     *
     * @throws PlanItemNotFound
     */
    private function find(array $rows, string $id): array
    {
        foreach ($rows as $row) {
            if ($row['id'] === $id) {
                return $row;
            }
        }

        throw new PlanItemNotFound('La actividad no existe en el cronograma.');
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function auditView(array $row): array
    {
        return [
            'name' => $row['name'],
            'is_milestone' => $row['is_milestone'],
            'start' => $row['start']->toDateString(),
            'end' => $row['end']->toDateString(),
            'scope_item_id' => $row['scope_item_id'],
            'predecessor_ids' => $row['predecessor_ids'],
        ];
    }
}
