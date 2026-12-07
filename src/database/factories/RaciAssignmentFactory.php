<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\RaciAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RaciAssignment>
 */
class RaciAssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => fn (): string => (string) Project::factory()->create()->getKey(),
            'scope_item_id' => 'elemento-1',
            'member_id' => 'miembro-1',
            'role' => 'R',
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn (): array => ['project_id' => (string) $project->getKey()]);
    }
}
