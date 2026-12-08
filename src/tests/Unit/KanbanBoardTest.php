<?php

use App\Services\Execution\KanbanBoard;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function boardTask(string $id, array $overrides = []): array
{
    return array_merge([
        'id' => $id,
        'status' => 'todo',
        'activity_id' => null,
        'backlog_item_id' => null,
        'assignee' => ['type' => 'team_member', 'id' => 'm1', 'name' => 'Ana'],
    ], $overrides);
}

/**
 * Alcance híbrido: el paquete p1 (EDT), el paquete p2 sin actividades y el elemento de backlog b1.
 *
 * @return array<int, array<string, mixed>>
 */
function boardScope(): array
{
    return [
        ['id' => 'p1', 'kind' => 'wbs', 'parent_id' => null, 'position' => 1, 'name' => 'Plataforma'],
        ['id' => 'p2', 'kind' => 'wbs', 'parent_id' => null, 'position' => 2, 'name' => 'Capacitación'],
        ['id' => 'b1', 'kind' => 'backlog', 'parent_id' => null, 'position' => 1, 'name' => 'Consultar horarios'],
    ];
}

/**
 * @return array<int, array<string, mixed>>
 */
function boardActivities(): array
{
    return [
        ['id' => 'a1', 'name' => 'Construcción', 'is_milestone' => false, 'scope_item_id' => 'p1'],
        ['id' => 'a2', 'name' => 'Pruebas', 'is_milestone' => false, 'scope_item_id' => null],
        ['id' => 'a3', 'name' => 'Entrega del MVP', 'is_milestone' => true, 'scope_item_id' => null],
    ];
}

it('agrupa las tareas en las cuatro columnas con su conteo (Task.status)', function (): void {
    $tasks = [
        boardTask('t1', ['status' => 'todo']),
        boardTask('t2', ['status' => 'todo']),
        boardTask('t3', ['status' => 'in_progress']),
        boardTask('t4', ['status' => 'done']),
    ];

    $board = KanbanBoard::build(boardScope(), boardActivities(), $tasks, ['m1']);

    expect(array_keys($board['columns']))->toBe(['todo', 'in_progress', 'in_review', 'done'])
        ->and($board['columns']['todo']['count'])->toBe(2)
        ->and($board['columns']['in_progress']['count'])->toBe(1)
        ->and($board['columns']['in_review']['count'])->toBe(0)
        ->and($board['columns']['done']['count'])->toBe(1)
        ->and($board['columns']['todo']['label'])->toBe('Por hacer');
});

it('lista las actividades sin tarea y excluye los hitos', function (): void {
    $tasks = [boardTask('t1', ['activity_id' => 'a1'])];

    $board = KanbanBoard::build(boardScope(), boardActivities(), $tasks, ['m1']);

    expect(array_column($board['missing']['activities'], 'id'))->toBe(['a2']);
});

it('lista los elementos de backlog sin tarea y los paquetes de trabajo sin tareas', function (): void {
    $tasks = [boardTask('t1', ['activity_id' => 'a1'])];

    $board = KanbanBoard::build(boardScope(), boardActivities(), $tasks, ['m1']);

    expect(array_column($board['missing']['backlog'], 'id'))->toBe(['b1'])
        ->and(array_column($board['missing']['packages'], 'id'))->toBe(['p2']);

    $covered = KanbanBoard::build(boardScope(), boardActivities(), [
        boardTask('t1', ['activity_id' => 'a1']),
        boardTask('t2', ['backlog_item_id' => 'b1']),
    ], ['m1']);

    expect($covered['missing']['backlog'])->toBe([]);
});

it('marca las tareas sin vínculo (Task.activity_id y Task.backlog_item_id vacíos)', function (): void {
    $tasks = [boardTask('t1'), boardTask('t2', ['activity_id' => 'a1']), boardTask('t3', ['backlog_item_id' => 'b1'])];

    $board = KanbanBoard::build(boardScope(), boardActivities(), $tasks, ['m1']);

    expect($board['flags']['t1']['unlinked'])->toBeTrue()
        ->and($board['flags']['t2']['unlinked'])->toBeFalse()
        ->and($board['flags']['t3']['unlinked'])->toBeFalse();
});

it('marca las tareas cuyo responsable ya no está activo', function (): void {
    $tasks = [
        boardTask('t1'),
        boardTask('t2', ['assignee' => ['type' => 'team_member', 'id' => 'm2', 'name' => 'Luis']]),
    ];

    $board = KanbanBoard::build(boardScope(), boardActivities(), $tasks, ['m1']);

    expect($board['flags']['t1']['no_active_assignee'])->toBeFalse()
        ->and($board['flags']['t2']['no_active_assignee'])->toBeTrue();
});
