<?php

use App\Services\Execution\DeliveryItems;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function deliveryTask(string $id, array $overrides = []): array
{
    return array_merge(['id' => $id, 'name' => 'Tarea '.$id, 'status' => 'todo', 'activity_id' => null, 'backlog_item_id' => null], $overrides);
}

/**
 * Paquete p1 con las actividades a1 y a2, paquete p2 sin tareas, un padre p0 (no es paquete) y los elementos de backlog b1 y b2.
 *
 * @return array<int, array<string, mixed>>
 */
function deliveryScope(): array
{
    return [
        ['id' => 'p0', 'kind' => 'wbs', 'parent_id' => null, 'position' => 1, 'name' => 'Fase'],
        ['id' => 'p1', 'kind' => 'wbs', 'parent_id' => 'p0', 'position' => 1, 'name' => 'Plataforma'],
        ['id' => 'p2', 'kind' => 'wbs', 'parent_id' => 'p0', 'position' => 2, 'name' => 'Despliegue'],
        ['id' => 'b1', 'kind' => 'backlog', 'parent_id' => null, 'position' => 1, 'name' => 'Consultar horarios'],
        ['id' => 'b2', 'kind' => 'backlog', 'parent_id' => null, 'position' => 2, 'name' => 'Pedir tutoría'],
    ];
}

/**
 * @return array<int, array<string, mixed>>
 */
function deliveryActivities(): array
{
    return [
        ['id' => 'a1', 'name' => 'Diseño', 'is_milestone' => false, 'scope_item_id' => 'p1'],
        ['id' => 'a2', 'name' => 'Construcción', 'is_milestone' => false, 'scope_item_id' => 'p1'],
        ['id' => 'a3', 'name' => 'Capacitación', 'is_milestone' => false, 'scope_item_id' => null],
    ];
}

it('un paquete con una actividad vinculada que tiene tareas es entregable', function (): void {
    $derived = DeliveryItems::derive(deliveryScope(), deliveryActivities(), [deliveryTask('t1', ['activity_id' => 'a1'])]);

    expect(array_keys($derived))->toBe(['p1'])
        ->and($derived['p1']['item']['name'])->toBe('Plataforma')
        ->and(array_column($derived['p1']['tasks'], 'id'))->toBe(['t1']);
});

it('un elemento de backlog con una tarea directa es entregable y uno sin tareas no lo es', function (): void {
    $derived = DeliveryItems::derive(deliveryScope(), deliveryActivities(), [deliveryTask('t1', ['backlog_item_id' => 'b1'])]);

    expect(array_keys($derived))->toBe(['b1'])
        ->and($derived)->not->toHaveKey('b2')
        ->and($derived)->not->toHaveKey('p2');
});

it('un paquete con tareas por dos actividades las reúne todas', function (): void {
    $derived = DeliveryItems::derive(deliveryScope(), deliveryActivities(), [
        deliveryTask('t1', ['activity_id' => 'a1']),
        deliveryTask('t2', ['activity_id' => 'a2']),
    ]);

    expect(array_column($derived['p1']['tasks'], 'id'))->toBe(['t1', 't2']);
});

it('tasksOf devuelve las tareas que faltan (no Hechas) o todas', function (): void {
    $derived = DeliveryItems::derive(deliveryScope(), deliveryActivities(), [
        deliveryTask('t1', ['activity_id' => 'a1', 'status' => 'done']),
        deliveryTask('t2', ['activity_id' => 'a2', 'status' => 'in_review']),
        deliveryTask('t3', ['activity_id' => 'a2', 'status' => 'todo']),
    ]);

    expect(array_column(DeliveryItems::tasksOf($derived['p1'], true), 'id'))->toBe(['t2', 't3'])
        ->and(array_column(DeliveryItems::tasksOf($derived['p1'], false), 'id'))->toBe(['t1', 't2', 't3']);
});

it('las tareas sin vínculo, o de una actividad sin alcance, no pertenecen a ningún entregable', function (): void {
    $derived = DeliveryItems::derive(deliveryScope(), deliveryActivities(), [
        deliveryTask('t1'),
        deliveryTask('t2', ['activity_id' => 'a3']),
    ]);

    expect($derived)->toBe([]);
});

it('un elemento de la EDT con hijos no es entregable aunque una actividad lo nombre', function (): void {
    $activities = [['id' => 'a9', 'name' => 'Fase', 'is_milestone' => false, 'scope_item_id' => 'p0']];

    expect(DeliveryItems::derive(deliveryScope(), $activities, [deliveryTask('t1', ['activity_id' => 'a9'])]))->toBe([]);
});
