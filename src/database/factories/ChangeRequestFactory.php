<?php

namespace Database\Factories;

use App\Enums\ChangeRequestStatus;
use App\Models\ChangeRequest;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChangeRequest>
 */
class ChangeRequestFactory extends Factory
{
    protected $model = ChangeRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => null,
            'sequence' => 1,
            'code' => 'SC-001',
            'title' => 'Ajuste de presupuesto de infraestructura',
            'description' => 'Se requiere ampliar la partida de licencias por mayor volumen de usuarios.',
            'justification' => 'La carga estimada en pruebas de rendimiento superó la proyección inicial.',
            'affected_baselines' => ['cost'],
            'impact' => [
                'scope' => 'Sin cambios en el alcance funcional.',
                'schedule' => 'Sin impacto en las fechas comprometidas.',
                'cost' => 'Incremento de $1,500.00 en la línea base de costo.',
            ],
            'proposed_changes' => [],
            'status' => ChangeRequestStatus::Pending->value,
            'decision' => null,
            'resulting_baselines' => [],
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn (): array => [
            'project_id' => $project->getProjectId(),
            'created_by' => $project->getProjectManagerId(),
            'updated_by' => $project->getProjectManagerId(),
        ]);
    }
}
