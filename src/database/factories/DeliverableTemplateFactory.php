<?php

namespace Database\Factories;

use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Models\DeliverableTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliverableTemplate>
 */
class DeliverableTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => 'deliverable_'.fake()->unique()->numerify('####'),
            'phase' => Phase::Initiation->value,
            'name' => 'Entregable '.fake()->unique()->numerify('###'),
            'description' => fake()->sentence(),
            'domains' => [PerformanceDomain::Planning->value],
            'mandatory' => true,
            'active' => true,
            'order' => 1,
        ];
    }

    public function forPhase(Phase $phase): static
    {
        return $this->state(fn (): array => ['phase' => $phase->value]);
    }

    public function optional(): static
    {
        return $this->state(fn (): array => ['mandatory' => false]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['active' => false]);
    }
}
