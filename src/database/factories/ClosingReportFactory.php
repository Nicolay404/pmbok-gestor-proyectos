<?php

namespace Database\Factories;

use App\Models\ClosingReport;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClosingReport>
 */
class ClosingReportFactory extends Factory
{
    protected $model = ClosingReport::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => null,
            'version' => 1,
            'conclusion' => 'El proyecto cumplió el alcance acordado con una desviación menor en cronograma.',
            'figures' => [],
            'report_date' => now()->toDateString(),
            'created_by' => null,
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn (): array => [
            'project_id' => $project->getProjectId(),
            'created_by' => $project->getProjectManagerId(),
        ]);
    }
}
