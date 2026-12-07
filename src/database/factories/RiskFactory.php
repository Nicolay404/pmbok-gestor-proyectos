<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Risk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Risk>
 */
class RiskFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => fn (): string => (string) Project::factory()->create()->getKey(),
            'description' => fake()->sentence(),
            'category_id' => 'categoria-1',
            'category_name' => 'Técnico',
            'probability' => 3,
            'impact' => 4,
            'severity' => 12,
            'response_strategy' => 'mitigate',
            'response_plan' => fake()->sentence(),
            'owner' => ['type' => 'team_member', 'id' => 'miembro-1', 'name' => 'Ana Paredes'],
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn (): array => ['project_id' => (string) $project->getKey()]);
    }
}
