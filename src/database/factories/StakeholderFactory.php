<?php

namespace Database\Factories;

use App\Enums\StakeholderStatus;
use App\Models\Project;
use App\Models\Stakeholder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stakeholder>
 */
class StakeholderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => fn (): string => (string) Project::factory()->create()->getKey(),
            'name' => fake()->name(),
            'role' => fake()->randomElement(['Sponsor', 'Usuario líder', 'Cliente', 'Equipo técnico']),
            'organization' => fake()->company(),
            'email' => fake()->unique()->safeEmail(),
            'power' => fake()->numberBetween(1, 5),
            'interest' => fake()->numberBetween(1, 5),
            'engagement_strategy' => fake()->sentence(),
            'status' => StakeholderStatus::Active->value,
            'deactivated_on' => null,
            'deactivation_reason' => null,
            'used' => false,
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn (): array => [
            'project_id' => (string) $project->getKey(),
            'created_by' => $project->manager_id,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => StakeholderStatus::Inactive->value,
            'deactivated_on' => now()->startOfDay(),
            'deactivation_reason' => 'Ya no participa en el proyecto',
        ]);
    }

    public function used(): static
    {
        return $this->state(fn (): array => ['used' => true]);
    }
}
