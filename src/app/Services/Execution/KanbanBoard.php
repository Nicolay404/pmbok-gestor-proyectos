<?php

namespace App\Services\Execution;

use App\Enums\TaskStatus;
use App\Services\Planning\ScopeTree;

/**
 * Datos del tablero a partir del plan y de las tareas, sin tocar la base: las cuatro columnas, lo que aún no tiene tarea
 * y las marcas de cada tarea (research R2 y R6).
 */
final class KanbanBoard
{
    /**
     * @param  list<array<string, mixed>>  $scopeItems  `scope_items` del plan.
     * @param  list<array<string, mixed>>  $activities  `activities` del plan.
     * @param  list<array<string, mixed>>  $tasks  Filas con `id`, `status`, `activity_id`, `backlog_item_id` y `assignee`.
     * @param  list<string>  $activeMemberIds  Ids de los miembros del equipo sin baja.
     * @return array{
     *     columns: array<string, array{label: string, count: int, tasks: list<array<string, mixed>>}>,
     *     missing: array{activities: list<array{id: string, name: string}>, backlog: list<array{id: string, name: string}>, packages: list<array{id: string, name: string}>},
     *     flags: array<string, array{unlinked: bool, no_active_assignee: bool}>
     * }
     */
    public static function build(array $scopeItems, array $activities, array $tasks, array $activeMemberIds): array
    {
        $columns = [];
        foreach (TaskStatus::cases() as $status) {
            $columns[$status->value] = ['label' => $status->label(), 'count' => 0, 'tasks' => []];
        }

        $coveredActivities = [];
        $coveredBacklog = [];
        $flags = [];

        foreach ($tasks as $task) {
            $status = (string) ($task['status'] instanceof TaskStatus ? $task['status']->value : $task['status']);
            if (isset($columns[$status])) {
                $columns[$status]['tasks'][] = $task;
                $columns[$status]['count']++;
            }

            $activityId = (string) ($task['activity_id'] ?? '');
            $backlogId = (string) ($task['backlog_item_id'] ?? '');
            if ($activityId !== '') {
                $coveredActivities[$activityId] = true;
            }
            if ($backlogId !== '') {
                $coveredBacklog[$backlogId] = true;
            }

            $flags[(string) $task['id']] = [
                'unlinked' => $activityId === '' && $backlogId === '',
                'no_active_assignee' => ! in_array((string) ($task['assignee']['id'] ?? ''), $activeMemberIds, true),
            ];
        }

        $coveredScope = $coveredBacklog;
        $missingActivities = [];
        foreach ($activities as $activity) {
            $id = (string) $activity['id'];
            if (isset($coveredActivities[$id])) {
                $scopeId = (string) ($activity['scope_item_id'] ?? '');
                if ($scopeId !== '') {
                    $coveredScope[$scopeId] = true;
                }

                continue;
            }

            if (! ($activity['is_milestone'] ?? false)) {
                $missingActivities[] = ['id' => $id, 'name' => (string) $activity['name']];
            }
        }

        $missingBacklog = [];
        $missingPackages = [];
        foreach ($scopeItems as $item) {
            $id = (string) $item['id'];
            if (isset($coveredScope[$id])) {
                continue;
            }

            if (($item['kind'] ?? '') === 'backlog') {
                $missingBacklog[] = ['id' => $id, 'name' => (string) $item['name']];
            } elseif (ScopeTree::isWorkPackage($scopeItems, $id)) {
                $missingPackages[] = ['id' => $id, 'name' => (string) $item['name']];
            }
        }

        return [
            'columns' => $columns,
            'missing' => ['activities' => $missingActivities, 'backlog' => $missingBacklog, 'packages' => $missingPackages],
            'flags' => $flags,
        ];
    }
}
