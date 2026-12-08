<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use App\Models\WorkLog;

/**
 * Servicio de lectura para otras specs (FR-010, contracts/ejecucion-y-motor.md): avance, horas y costo real agrupados por
 * tarea, actividad, elemento del backlog y proyecto. No escribe y lee solo `tasks` y `work_logs`.
 */
class ExecutionProgress
{
    /**
     * @return array{
     *     tasks: array<string, array<string, mixed>>,
     *     activities: array<string, array{progress: float, hours: float, actual_cost_cents: int, tasks_count: int}>,
     *     backlog_items: array<string, array{progress: float, hours: float, actual_cost_cents: int, tasks_count: int}>,
     *     unlinked: array{tasks_count: int, hours: float, actual_cost_cents: int},
     *     totals: array{tasks_count: int, hours: float, actual_cost_cents: int, progress: float}
     * }
     */
    public function forProject(Project $project): array
    {
        $projectId = $project->getProjectId();

        /** @var array<string, array{hours: float, cents: int}> $sums */
        $sums = [];
        foreach (WorkLog::query()->where('project_id', $projectId)->get() as $log) {
            $sums[$log->task_id] ??= ['hours' => 0.0, 'cents' => 0];
            $sums[$log->task_id]['hours'] += $log->hours;
            $sums[$log->task_id]['cents'] += $log->amount_cents;
        }

        $tasks = [];
        $activities = [];
        $backlog = [];
        $unlinked = ['tasks_count' => 0, 'hours' => 0.0, 'actual_cost_cents' => 0];
        $totals = ['tasks_count' => 0, 'hours' => 0.0, 'actual_cost_cents' => 0, 'progress' => 0.0];
        $progressSum = 0;

        foreach (Task::query()->where('project_id', $projectId)->get() as $task) {
            $id = (string) $task->getKey();
            $hours = $sums[$id]['hours'] ?? 0.0;
            $cents = $sums[$id]['cents'] ?? 0;

            $tasks[$id] = [
                'name' => $task->name,
                'status' => $task->status->value,
                'progress' => $task->progress,
                'activity_id' => $task->activity_id,
                'backlog_item_id' => $task->backlog_item_id,
                'hours' => $hours,
                'actual_cost_cents' => $cents,
            ];

            if ($task->activity_id !== null) {
                $this->add($activities, $task->activity_id, $task->progress, $hours, $cents);
            } elseif ($task->backlog_item_id !== null) {
                $this->add($backlog, $task->backlog_item_id, $task->progress, $hours, $cents);
            } else {
                $unlinked['tasks_count']++;
                $unlinked['hours'] += $hours;
                $unlinked['actual_cost_cents'] += $cents;
            }

            $totals['tasks_count']++;
            $totals['hours'] += $hours;
            $totals['actual_cost_cents'] += $cents;
            $progressSum += $task->progress;
        }

        $totals['progress'] = $totals['tasks_count'] === 0 ? 0.0 : $progressSum / $totals['tasks_count'];

        return [
            'tasks' => $tasks,
            'activities' => $this->average($activities),
            'backlog_items' => $this->average($backlog),
            'unlinked' => $unlinked,
            'totals' => $totals,
        ];
    }

    /**
     * @param  array<string, array<string, int|float>>  $groups
     */
    private function add(array &$groups, string $key, int $progress, float $hours, int $cents): void
    {
        $groups[$key] ??= ['progress' => 0, 'hours' => 0.0, 'actual_cost_cents' => 0, 'tasks_count' => 0];
        $groups[$key]['progress'] += $progress;
        $groups[$key]['hours'] += $hours;
        $groups[$key]['actual_cost_cents'] += $cents;
        $groups[$key]['tasks_count']++;
    }

    /**
     * @param  array<string, array<string, int|float>>  $groups  Con `progress` como suma de los avances.
     * @return array<string, array{progress: float, hours: float, actual_cost_cents: int, tasks_count: int}>
     */
    private function average(array $groups): array
    {
        $result = [];

        foreach ($groups as $key => $group) {
            $result[$key] = [
                'progress' => (float) $group['progress'] / (int) $group['tasks_count'],
                'hours' => (float) $group['hours'],
                'actual_cost_cents' => (int) $group['actual_cost_cents'],
                'tasks_count' => (int) $group['tasks_count'],
            ];
        }

        return $result;
    }
}
