<?php

namespace App\Services;

use App\Data\CharterData;
use App\Enums\BudgetCategory;
use App\Exceptions\Planning\InvalidBudgetLine;
use App\Exceptions\Planning\PlanItemNotFound;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\Planning\BudgetSummary;
use InvalidArgumentException;
use MongoDB\BSON\ObjectId;

/**
 * Presupuesto del proyecto por partidas ligadas a actividades (FR-011 a FR-013, research R9). Los importes se guardan en
 * centavos de dólar y se escriben con una escritura condicional por versión (research R2).
 */
class BudgetService
{
    public function __construct(
        private readonly PlanningService $planning,
        private readonly AuditLogger $audit,
        private readonly PlanningDeliverableSync $sync,
    ) {}

    /**
     * Totales del presupuesto frente al presupuesto preliminar del acta de constitución (spec 004).
     */
    public function summary(Project $project, ProjectPlan $plan): BudgetSummary
    {
        $preliminary = ProjectCharter::query()->where('project_id', $project->getProjectId())->value('preliminary_budget_cents');

        return new BudgetSummary($plan->budget_lines, $preliminary !== null ? (int) $preliminary : null);
    }

    /**
     * @param  array<string, mixed>  $data  `activity_id`, `category`, `description` y `amount` (importe en dólares).
     *
     * @throws InvalidBudgetLine
     */
    public function addLine(Project $project, int $version, array $data, User $actor): ProjectPlan
    {
        [$plan, $expected] = $this->planning->planForWrite($project, $version, $actor);

        $line = $this->build((string) new ObjectId, $data, $plan);
        $lines = [...$plan->budget_lines, $line];
        $updated = $this->planning->commit($plan, $expected, ['budget_lines' => $lines], $actor);

        $this->audit->record('budget_line.created', 'project_plan', (string) $updated->getKey(), null, $line, $actor);
        $this->sync->sync($project, $actor);

        return $updated;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidBudgetLine
     */
    public function updateLine(Project $project, int $version, string $lineId, array $data, User $actor): ProjectPlan
    {
        [$plan, $expected] = $this->planning->planForWrite($project, $version, $actor);
        $current = $this->find($plan, $lineId);

        $line = $this->build($lineId, $data, $plan);
        $lines = array_map(static fn (array $row): array => $row['id'] === $lineId ? $line : $row, $plan->budget_lines);
        $updated = $this->planning->commit($plan, $expected, ['budget_lines' => $lines], $actor);

        $this->audit->record('budget_line.updated', 'project_plan', (string) $updated->getKey(), $current, $line, $actor);
        $this->sync->sync($project, $actor);

        return $updated;
    }

    public function deleteLine(Project $project, int $version, string $lineId, User $actor): ProjectPlan
    {
        [$plan, $expected] = $this->planning->planForWrite($project, $version, $actor);
        $current = $this->find($plan, $lineId);

        $lines = array_values(array_filter($plan->budget_lines, static fn (array $row): bool => $row['id'] !== $lineId));
        $updated = $this->planning->commit($plan, $expected, ['budget_lines' => $lines], $actor);

        $this->audit->record('budget_line.deleted', 'project_plan', (string) $updated->getKey(), $current, null, $actor);
        $this->sync->sync($project, $actor);

        return $updated;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws InvalidBudgetLine
     */
    private function build(string $id, array $data, ProjectPlan $plan): array
    {
        $activityId = (string) ($data['activity_id'] ?? '');

        if (! collect($plan->activities)->contains('id', $activityId)) {
            throw new InvalidBudgetLine('La actividad elegida no existe en el cronograma de este proyecto.');
        }

        try {
            $cents = CharterData::budgetToCents((string) $data['amount']);
        } catch (InvalidArgumentException) {
            throw new InvalidBudgetLine('Ingresa un importe en dólares mayor que 0, con hasta 2 decimales.');
        }

        return [
            'id' => $id,
            'activity_id' => $activityId,
            'category' => BudgetCategory::from((string) $data['category'])->value,
            'description' => trim((string) $data['description']),
            'amount_cents' => $cents,
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @throws PlanItemNotFound
     */
    private function find(ProjectPlan $plan, string $lineId): array
    {
        foreach ($plan->budget_lines as $line) {
            if ($line['id'] === $lineId) {
                return $line;
            }
        }

        throw new PlanItemNotFound('La partida no existe en el presupuesto.');
    }
}
