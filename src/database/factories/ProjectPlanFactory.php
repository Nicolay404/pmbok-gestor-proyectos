<?php

namespace Database\Factories;

use App\Enums\PlanStatus;
use App\Models\Project;
use App\Models\ProjectPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectPlan>
 */
class ProjectPlanFactory extends Factory
{
    /**
     * Plan abierto y vacío.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => fn (): string => (string) Project::factory()->create()->getKey(),
            'approach' => null,
            'approach_rationale' => null,
            'scope_statement' => ['included' => null, 'excluded' => null],
            'scope_items' => [],
            'activities' => [],
            'budget_lines' => [],
            'status' => PlanStatus::Open->value,
            'version' => 1,
            'baseline_version' => 0,
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn (): array => [
            'project_id' => (string) $project->getKey(),
            'created_by' => $project->manager_id,
            'updated_by' => $project->manager_id,
        ]);
    }

    public function frozen(): static
    {
        return $this->state(fn (): array => [
            'status' => PlanStatus::Frozen->value,
            'baseline_version' => 1,
            'frozen_at' => now(),
        ]);
    }
}
