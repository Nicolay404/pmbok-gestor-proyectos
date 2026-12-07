<?php

namespace Database\Factories;

use App\Models\RiskCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RiskCategory>
 */
class RiskCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Categoría '.fake()->unique()->numerify('###');

        return ['name' => $name, 'name_key' => RiskCategory::keyFor($name), 'active' => true, 'order' => fake()->numberBetween(1, 99)];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['active' => false]);
    }
}
