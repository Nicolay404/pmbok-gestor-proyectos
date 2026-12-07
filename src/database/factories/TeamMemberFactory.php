<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => fn (): string => (string) Project::factory()->create()->getKey(),
            'name' => fake()->name(),
            'role' => fake()->randomElement(['Líder técnica', 'Desarrollador', 'Analista de calidad', 'Diseñadora']),
            'email' => fake()->unique()->safeEmail(),
            'allocation' => 100,
            'joined_on' => now()->subMonth()->startOfDay(),
            'left_on' => null,
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn (): array => ['project_id' => (string) $project->getKey()]);
    }

    public function left(): static
    {
        return $this->state(fn (): array => ['left_on' => now()->subDay()->startOfDay()]);
    }
}
