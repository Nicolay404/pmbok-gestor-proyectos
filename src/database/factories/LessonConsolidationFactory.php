<?php

namespace Database\Factories;

use App\Models\LessonConsolidation;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonConsolidation>
 */
class LessonConsolidationFactory extends Factory
{
    protected $model = LessonConsolidation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => null,
            'lessons_count' => 1,
            'confirmed_by' => null,
            'confirmed_at' => now(),
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn (): array => [
            'project_id' => $project->getProjectId(),
            'confirmed_by' => (string) $project->getProjectManagerId(),
        ]);
    }
}
