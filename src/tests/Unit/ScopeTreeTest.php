<?php

use App\Exceptions\Planning\InvalidScopeMove;
use App\Exceptions\Planning\ScopeItemInUse;
use App\Services\Planning\ScopeTree;

/**
 * EDT de prueba: 1 Producto (1.1 Diseño, 1.2 Desarrollo con 1.2.1 API) y 2 Gestión.
 *
 * @return list<array<string, mixed>>
 */
function sampleTree(): array
{
    return [
        planScopeItem(['id' => 'a', 'name' => 'Producto', 'position' => 1]),
        planScopeItem(['id' => 'b', 'name' => 'Gestión', 'position' => 2]),
        planScopeItem(['id' => 'a1', 'name' => 'Diseño', 'parent_id' => 'a', 'position' => 1]),
        planScopeItem(['id' => 'a2', 'name' => 'Desarrollo', 'parent_id' => 'a', 'position' => 2]),
        planScopeItem(['id' => 'a21', 'name' => 'API', 'parent_id' => 'a2', 'position' => 1]),
    ];
}

it('calcula el código jerárquico según la posición y el padre (ScopeItem.position, ScopeItem.parent_id)', function (): void {
    expect(ScopeTree::codes(sampleTree()))->toBe([
        'a' => '1',
        'a1' => '1.1',
        'a2' => '1.2',
        'a21' => '1.2.1',
        'b' => '2',
    ]);
});

it('identifica como paquetes de trabajo a los elementos de la EDT sin hijos', function (): void {
    $items = sampleTree();

    expect(ScopeTree::isWorkPackage($items, 'a'))->toBeFalse()
        ->and(ScopeTree::isWorkPackage($items, 'a2'))->toBeFalse()
        ->and(ScopeTree::isWorkPackage($items, 'a1'))->toBeTrue()
        ->and(ScopeTree::isWorkPackage($items, 'a21'))->toBeTrue()
        ->and(ScopeTree::isWorkPackage($items, 'b'))->toBeTrue();
});

it('recorre la EDT en profundidad con código, nivel y marca de paquete de trabajo', function (): void {
    $rows = ScopeTree::outline(sampleTree());

    expect(array_column($rows, 'id'))->toBe(['a', 'a1', 'a2', 'a21', 'b'])
        ->and(array_column($rows, 'code'))->toBe(['1', '1.1', '1.2', '1.2.1', '2'])
        ->and(array_column($rows, 'depth'))->toBe([1, 2, 2, 3, 1])
        ->and(array_column($rows, 'is_work_package'))->toBe([false, true, false, true, true]);
});

it('añade al final de sus hermanos y asigna ScopeItem.position', function (): void {
    $items = ScopeTree::add(sampleTree(), planScopeItem(['id' => 'a3', 'name' => 'Pruebas', 'parent_id' => 'a', 'position' => 0]));

    expect(collect($items)->firstWhere('id', 'a3')['position'])->toBe(3)
        ->and(ScopeTree::codes($items)['a3'])->toBe('1.3');
});

it('rechaza superar la profundidad máxima (config planning.max_wbs_depth)', function (): void {
    config(['planning.max_wbs_depth' => 3]);

    expect(fn () => ScopeTree::add(sampleTree(), planScopeItem(['parent_id' => 'a21', 'position' => 0])))
        ->toThrow(InvalidScopeMove::class);
});

it('rechaza un padre que no existe', function (): void {
    expect(fn () => ScopeTree::add(sampleTree(), planScopeItem(['parent_id' => 'no-existe'])))
        ->toThrow(InvalidScopeMove::class);
});

it('cambia de padre, renumera a los hermanos que quedan y añade al final del nuevo padre', function (): void {
    $items = ScopeTree::move(sampleTree(), 'a1', 'b');
    $codes = ScopeTree::codes($items);

    expect($codes['a1'])->toBe('2.1')
        ->and($codes['a2'])->toBe('1.1')
        ->and($codes['a21'])->toBe('1.1.1');
});

it('permite mover a la raíz', function (): void {
    $codes = ScopeTree::codes(ScopeTree::move(sampleTree(), 'a21', null));

    expect($codes['a21'])->toBe('3')
        ->and($codes['a2'])->toBe('1.2');
});

it('rechaza mover un elemento bajo uno de sus descendientes o bajo sí mismo', function (): void {
    expect(fn () => ScopeTree::move(sampleTree(), 'a', 'a21'))->toThrow(InvalidScopeMove::class)
        ->and(fn () => ScopeTree::move(sampleTree(), 'a', 'a'))->toThrow(InvalidScopeMove::class);
});

it('rechaza mover si el subárbol supera la profundidad máxima', function (): void {
    config(['planning.max_wbs_depth' => 3]);

    expect(fn () => ScopeTree::move(sampleTree(), 'a', 'b'))->toThrow(InvalidScopeMove::class);
    expect(fn () => ScopeTree::move(sampleTree(), 'a1', 'b'))->not->toThrow(InvalidScopeMove::class);
    expect(fn () => ScopeTree::move(sampleTree(), 'b', 'a21'))->toThrow(InvalidScopeMove::class);
});

it('sube y baja entre hermanos intercambiando posiciones, sin huecos', function (): void {
    $down = ScopeTree::shift(sampleTree(), 'a1', 'down');
    $codes = ScopeTree::codes($down);

    expect($codes['a1'])->toBe('1.2')
        ->and($codes['a2'])->toBe('1.1');

    $up = ScopeTree::shift($down, 'a1', 'up');
    expect(ScopeTree::codes($up)['a1'])->toBe('1.1');
});

it('no cambia nada al subir el primero o bajar el último', function (): void {
    expect(ScopeTree::shift(sampleTree(), 'a', 'up'))->toBe(sampleTree())
        ->and(ScopeTree::shift(sampleTree(), 'b', 'down'))->toBe(sampleTree());
});

it('elimina una hoja y renumera; rechaza eliminar un elemento con hijos', function (): void {
    $items = ScopeTree::remove(sampleTree(), 'a1');

    expect(ScopeTree::codes($items))->toBe(['a' => '1', 'a2' => '1.1', 'a21' => '1.1.1', 'b' => '2'])
        ->and(fn () => ScopeTree::remove(sampleTree(), 'a'))->toThrow(ScopeItemInUse::class);
});

it('ordena el backlog por prioridad (ScopeItem.position)', function (): void {
    $items = [
        planScopeItem(['id' => 'x', 'kind' => 'backlog', 'name' => 'Segundo', 'position' => 2]),
        planScopeItem(['id' => 'y', 'kind' => 'backlog', 'name' => 'Primero', 'position' => 1]),
        planScopeItem(['id' => 'w', 'kind' => 'wbs', 'name' => 'De la EDT', 'position' => 1]),
    ];

    expect(array_column(ScopeTree::backlog($items), 'id'))->toBe(['y', 'x']);
});

it('sube y baja elementos del backlog sin tocar la EDT', function (): void {
    $items = [
        planScopeItem(['id' => 'x', 'kind' => 'backlog', 'position' => 1]),
        planScopeItem(['id' => 'y', 'kind' => 'backlog', 'position' => 2]),
        planScopeItem(['id' => 'w', 'kind' => 'wbs', 'position' => 1]),
    ];

    $moved = ScopeTree::shift($items, 'y', 'up');

    expect(array_column(ScopeTree::backlog($moved), 'id'))->toBe(['y', 'x'])
        ->and(collect($moved)->firstWhere('id', 'w')['position'])->toBe(1);
});
