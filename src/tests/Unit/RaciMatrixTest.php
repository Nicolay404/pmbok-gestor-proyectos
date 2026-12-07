<?php

use App\Services\Planning\RaciMatrix;
use Illuminate\Support\Carbon;

/**
 * @return list<array{id: string, name: string, left_on: Carbon|null}>
 */
function raciMembers(): array
{
    return [
        ['id' => 'm1', 'name' => 'Ana', 'left_on' => null],
        ['id' => 'm2', 'name' => 'Luis', 'left_on' => null],
        ['id' => 'm3', 'name' => 'Eva', 'left_on' => Carbon::parse('2027-01-10')],
    ];
}

it('toma como filas los paquetes de trabajo y los elementos del backlog, no los elementos con hijos (FR-018)', function (): void {
    $items = [
        planScopeItem(['id' => 'a', 'name' => 'Producto', 'position' => 1]),
        planScopeItem(['id' => 'a1', 'name' => 'Diseño', 'parent_id' => 'a', 'position' => 1]),
        planScopeItem(['id' => 'b', 'name' => 'Gestión', 'position' => 2]),
        planScopeItem(['id' => 'x', 'kind' => 'backlog', 'name' => 'Matricularse', 'position' => 1]),
    ];

    $rows = RaciMatrix::rowsFor($items);

    expect(array_column($rows, 'id'))->toBe(['a1', 'b', 'x'])
        ->and(array_column($rows, 'label'))->toBe(['1.1 Diseño', '2 Gestión', '#1 Matricularse']);
});

it('una fila con exactamente una A y al menos una R está completa', function (): void {
    $matrix = RaciMatrix::build(
        [['id' => 'a1', 'label' => '1.1 Diseño']],
        raciMembers(),
        ['a1' => ['m1' => 'A', 'm2' => 'R']],
    );

    expect($matrix['rows'][0]['complete'])->toBeTrue()
        ->and($matrix['rows'][0]['reasons'])->toBe([])
        ->and($matrix['rows'][0]['cells'])->toBe(['m1' => 'A', 'm2' => 'R', 'm3' => null])
        ->and($matrix['complete'])->toBeTrue();
});

it('marca la fila incompleta con su motivo: sin A, con dos A o sin R (RaciAssignment.role)', function (array $cells, string $reason): void {
    $matrix = RaciMatrix::build([['id' => 'a1', 'label' => '1.1 Diseño']], raciMembers(), ['a1' => $cells]);

    expect($matrix['rows'][0]['complete'])->toBeFalse()
        ->and($matrix['rows'][0]['reasons'])->toContain($reason)
        ->and($matrix['complete'])->toBeFalse();
})->with([
    'sin A' => [['m1' => 'R', 'm2' => 'C'], 'Falta quien aprueba (A)'],
    'dos A' => [['m1' => 'A', 'm2' => 'A'], 'Hay más de una A'],
    'sin R' => [['m1' => 'A', 'm2' => 'C'], 'Falta un responsable (R)'],
    'solo consultados' => [['m1' => 'C', 'm2' => 'I'], 'Falta quien aprueba (A)'],
    'fila vacía' => [[], 'Falta un responsable (R)'],
]);

it('una sola persona puede ser A y R de la misma fila solo con dos celdas distintas, no con una', function (): void {
    $matrix = RaciMatrix::build([['id' => 'a1', 'label' => '1.1 Diseño']], raciMembers(), ['a1' => ['m1' => 'A']]);

    expect($matrix['rows'][0]['complete'])->toBeFalse()
        ->and($matrix['rows'][0]['reasons'])->toBe(['Falta un responsable (R)']);
});

it('sin filas o sin miembros la matriz no está completa', function (): void {
    expect(RaciMatrix::build([], raciMembers(), [])['complete'])->toBeFalse()
        ->and(RaciMatrix::build([['id' => 'a1', 'label' => 'x']], [], [])['complete'])->toBeFalse();
});

it('basta una fila incompleta para que toda la matriz lo esté, y cuenta las incompletas', function (): void {
    $matrix = RaciMatrix::build(
        [['id' => 'a1', 'label' => 'Uno'], ['id' => 'b', 'label' => 'Dos']],
        raciMembers(),
        ['a1' => ['m1' => 'A', 'm2' => 'R'], 'b' => ['m1' => 'R']],
    );

    expect($matrix['rows'][0]['complete'])->toBeTrue()
        ->and($matrix['rows'][1]['complete'])->toBeFalse()
        ->and($matrix['incomplete'])->toBe(1)
        ->and($matrix['complete'])->toBeFalse();
});

it('marca a los miembros con baja y conserva sus asignaciones', function (): void {
    $matrix = RaciMatrix::build(
        [['id' => 'a1', 'label' => 'Uno']],
        raciMembers(),
        ['a1' => ['m1' => 'A', 'm3' => 'R']],
    );

    expect(array_column($matrix['members'], 'left'))->toBe([false, false, true])
        ->and($matrix['rows'][0]['cells']['m3'])->toBe('R')
        ->and($matrix['rows'][0]['complete'])->toBeTrue();
});
