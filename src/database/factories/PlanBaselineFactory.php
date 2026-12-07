<?php

namespace Database\Factories;

use App\Enums\BaselineKind;
use App\Models\PlanBaseline;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanBaseline>
 */
class PlanBaselineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => fn (): string => (string) Project::factory()->create()->getKey(),
            'kind' => BaselineKind::Scope->value,
            'version' => 1,
            'snapshot' => [],
            'source' => ['type' => 'phase_approval'],
            'frozen_at' => now(),
        ];
    }
}
