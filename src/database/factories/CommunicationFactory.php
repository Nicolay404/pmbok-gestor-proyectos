<?php

namespace Database\Factories;

use App\Models\Communication;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Communication>
 */
class CommunicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => fn (): string => (string) Project::factory()->create()->getKey(),
            'information' => fake()->sentence(),
            'stakeholder_ids' => [],
            'frequency' => 'weekly',
            'medium' => 'email',
            'owner' => ['type' => 'team_member', 'id' => 'miembro-1', 'name' => 'Ana Paredes'],
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn (): array => ['project_id' => (string) $project->getKey()]);
    }
}
