<?php

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;
use MongoDB\BSON\ObjectId;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Tarea "Por hacer" sin vínculo con el plan.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->startOfDay();

        return [
            'project_id' => fn (): string => (string) Project::factory()->create()->getKey(),
            'name' => fake()->sentence(3),
            'description' => null,
            'status' => TaskStatus::Todo->value,
            'progress' => 0,
            'assignee' => ['type' => 'team_member', 'id' => (string) new ObjectId, 'name' => fake()->name()],
            'planned_start' => $start,
            'planned_end' => $start->copy()->addDays(5),
            'actual_start' => null,
            'actual_end' => null,
            'activity_id' => null,
            'backlog_item_id' => null,
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn (): array => [
            'project_id' => (string) $project->getKey(),
            'created_by' => $project->manager_id,
            'updated_by' => $project->manager_id,
        ]);
    }

    public function forActivity(string $activityId): static
    {
        return $this->state(fn (): array => ['activity_id' => $activityId, 'backlog_item_id' => null]);
    }

    public function forBacklogItem(string $itemId): static
    {
        return $this->state(fn (): array => ['backlog_item_id' => $itemId, 'activity_id' => null]);
    }

    public function done(): static
    {
        return $this->state(fn (): array => [
            'status' => TaskStatus::Done->value,
            'progress' => 100,
            'actual_start' => now()->subDays(3)->startOfDay(),
            'actual_end' => now()->startOfDay(),
        ]);
    }

    public function inProgress(int $progress = 40): static
    {
        return $this->state(fn (): array => [
            'status' => TaskStatus::InProgress->value,
            'progress' => $progress,
            'actual_start' => now()->subDay()->startOfDay(),
        ]);
    }
}
