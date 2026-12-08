<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Task;
use App\Models\WorkLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use MongoDB\BSON\ObjectId;

/**
 * @extends Factory<WorkLog>
 */
class WorkLogFactory extends Factory
{
    /**
     * Dos horas de ayer con un monto de 50,00.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => fn (): string => (string) Project::factory()->create()->getKey(),
            'task_id' => fn (): string => (string) new ObjectId,
            'worked_on' => now()->subDay()->startOfDay(),
            'member' => ['id' => (string) new ObjectId, 'name' => fake()->name()],
            'hours' => 2.0,
            'amount_cents' => 5000,
            'note' => null,
        ];
    }

    public function forTask(Task $task): static
    {
        return $this->state(fn (): array => [
            'project_id' => $task->project_id,
            'task_id' => (string) $task->getKey(),
            'created_by' => $task->created_by,
            'updated_by' => $task->updated_by,
        ]);
    }
}
