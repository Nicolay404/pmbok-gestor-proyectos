<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\QualityCriterion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QualityCriterion>
 */
class QualityCriterionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => fn (): string => (string) Project::factory()->create()->getKey(),
            'scope_item_id' => null,
            'description' => fake()->sentence(),
            'metric' => 'Cero defectos críticos abiertos',
            'verification_method' => 'Revisión en la demostración de cierre',
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn (): array => ['project_id' => (string) $project->getKey()]);
    }
}
