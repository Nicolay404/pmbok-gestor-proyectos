<?php

namespace Database\Factories;

use App\Enums\CharterEventType;
use App\Enums\CharterStatus;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use Illuminate\Database\Eloquent\Factories\Factory;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

/**
 * @extends Factory<ProjectCharter>
 */
class ProjectCharterFactory extends Factory
{
    /**
     * Borrador con los textos y fechas completos; sin sponsor.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => fn (): string => (string) Project::factory()->create()->getKey(),
            'objective' => fake()->sentence(),
            'business_justification' => fake()->paragraph(),
            'high_level_scope' => fake()->paragraph(),
            'preliminary_budget_cents' => 1_250_000,
            'preliminary_start' => now()->startOfDay(),
            'preliminary_end' => now()->addMonths(6)->startOfDay(),
            'sponsor_id' => null,
            'assumptions' => ['El equipo está disponible a tiempo completo.'],
            'constraints' => ['El presupuesto no puede ampliarse.'],
            'status' => CharterStatus::Draft->value,
            'version' => 1,
            'history' => [],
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

    /**
     * Acta completa aprobada por el sponsor indicado, con su decisión en el historial.
     */
    public function approvedBy(Stakeholder $sponsor): static
    {
        return $this->state(fn (array $attributes): array => [
            'sponsor_id' => (string) $sponsor->getKey(),
            'status' => CharterStatus::Approved->value,
            'version' => 2,
            'history' => [[
                'id' => (string) new ObjectId,
                'type' => CharterEventType::Approved->value,
                'sponsor' => ['stakeholder_id' => (string) $sponsor->getKey(), 'name' => $sponsor->name, 'role' => $sponsor->role],
                'decided_on' => new UTCDateTime(now()->startOfDay()),
                'comment' => 'Aprobada en el comité de proyectos.',
                'attachment' => null,
                'recorded_by' => $attributes['created_by'] ?? null,
                'recorded_at' => new UTCDateTime(now()),
            ]],
        ]);
    }
}
