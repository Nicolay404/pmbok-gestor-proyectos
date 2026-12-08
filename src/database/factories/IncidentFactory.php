<?php

namespace Database\Factories;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use MongoDB\BSON\ObjectId;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    /**
     * Incidente abierto de prioridad media, reportado hoy.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => fn (): string => (string) Project::factory()->create()->getKey(),
            'title' => fake()->sentence(4),
            'description' => null,
            'priority' => IncidentPriority::Medium->value,
            'status' => IncidentStatus::Open->value,
            'assignee' => ['type' => 'team_member', 'id' => (string) new ObjectId, 'name' => fake()->name()],
            'reported_on' => now()->startOfDay(),
            'resolution' => null,
            'resolved_on' => null,
            'task_id' => null,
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

    public function resolved(string $resolution = 'Se corrigió y se verificó.'): static
    {
        return $this->state(fn (): array => [
            'status' => IncidentStatus::Resolved->value,
            'resolution' => $resolution,
            'resolved_on' => now()->startOfDay(),
        ]);
    }
}
