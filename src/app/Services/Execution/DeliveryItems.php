<?php

namespace App\Services\Execution;

use App\Services\Planning\ScopeTree;

/**
 * Entregables derivados del plan y de las tareas (research R5). Es lógica pura, sin acceso a la base: un entregable es todo
 * paquete de trabajo de la EDT o elemento de backlog que tiene al menos una tarea. Una tarea pertenece a un elemento si su
 * `backlog_item_id` es el id del elemento o su actividad tiene `scope_item_id` igual a ese id.
 */
final class DeliveryItems
{
    /**
     * @param  array<int, array<string, mixed>>  $scopeItems  Elementos de alcance del plan.
     * @param  array<int, array<string, mixed>>  $activities  Actividades del cronograma.
     * @param  array<int, array<string, mixed>>  $tasks  Filas con `id`, `status`, `activity_id` y `backlog_item_id`.
     * @return array<string, array{item: array<string, mixed>, tasks: list<array<string, mixed>>}> Por id del elemento, en orden del plan.
     */
    public static function derive(array $scopeItems, array $activities, array $tasks): array
    {
        $scopeOfActivity = [];
        foreach ($activities as $activity) {
            if (($activity['scope_item_id'] ?? null) !== null) {
                $scopeOfActivity[(string) $activity['id']] = (string) $activity['scope_item_id'];
            }
        }

        $byElement = [];
        foreach ($tasks as $task) {
            $element = ($task['backlog_item_id'] ?? null) !== null
                ? (string) $task['backlog_item_id']
                : ($scopeOfActivity[(string) ($task['activity_id'] ?? '')] ?? null);

            if ($element !== null) {
                $byElement[$element][] = $task;
            }
        }

        $derived = [];
        foreach ($scopeItems as $item) {
            $id = (string) $item['id'];

            if (! isset($byElement[$id])) {
                continue;
            }

            if ($item['kind'] === 'backlog' || ScopeTree::isWorkPackage($scopeItems, $id)) {
                $derived[$id] = ['item' => $item, 'tasks' => $byElement[$id]];
            }
        }

        return $derived;
    }

    /**
     * Tareas de un entregable derivado; con `$missingOnly`, solo las que no están "Hechas".
     *
     * @param  array{item: array<string, mixed>, tasks: list<array<string, mixed>>}  $delivery
     * @return list<array<string, mixed>>
     */
    public static function tasksOf(array $delivery, bool $missingOnly = false): array
    {
        if (! $missingOnly) {
            return $delivery['tasks'];
        }

        return array_values(array_filter($delivery['tasks'], static fn (array $task): bool => $task['status'] !== 'done'));
    }
}
