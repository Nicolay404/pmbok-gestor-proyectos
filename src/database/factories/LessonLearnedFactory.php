<?php

namespace Database\Factories;

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Models\LessonLearned;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonLearned>
 */
class LessonLearnedFactory extends Factory
{
    protected $model = LessonLearned::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => null,
            'title' => 'Validación temprana de integraciones contables',
            'domain' => PerformanceDomain::Measurement->value,
            'phase' => Phase::MonitoringControl->value,
            'category' => LessonCategory::Improvement->value,
            'situation' => 'Las diferencias de formato con el ERP se detectaron en la segunda iteración.',
            'recommendation' => 'Ejecutar pruebas de contrato con datos reales antes de cerrar Planificación.',
            'recorded_on' => now()->toDateString(),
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
