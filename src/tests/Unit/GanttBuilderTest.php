<?php

use App\Services\Planning\GanttBuilder;
use Illuminate\Support\Carbon;

function ganttRow(string $id, string $name, string $start, string $end, array $predecessors = [], bool $milestone = false, int $order = 1): array
{
    return planActivity([
        'id' => $id,
        'name' => $name,
        'start' => Carbon::parse($start),
        'end' => Carbon::parse($end),
        'predecessor_ids' => $predecessors,
        'is_milestone' => $milestone,
        'order' => $order,
    ]);
}

it('calcula el rango con un día de margen a cada lado', function (): void {
    $gantt = GanttBuilder::build([
        ganttRow('a', 'A', '2027-02-01', '2027-02-10'),
        ganttRow('b', 'B', '2027-02-11', '2027-02-20', ['a'], false, 2),
    ]);

    expect($gantt['start']->toDateString())->toBe('2027-01-31')
        ->and($gantt['end']->toDateString())->toBe('2027-02-21')
        ->and($gantt['days'])->toBe(22);
});

it('da a cada fila su posición y ancho en porcentaje y los mantiene dentro de 0 a 100', function (): void {
    $gantt = GanttBuilder::build([
        ganttRow('a', 'A', '2027-02-01', '2027-02-10'),
        ganttRow('b', 'B', '2027-02-11', '2027-02-20', ['a'], false, 2),
    ]);

    foreach ($gantt['rows'] as $row) {
        expect($row['left'])->toBeGreaterThanOrEqual(0)
            ->and($row['left'] + $row['width'])->toBeLessThanOrEqual(100.01);
    }

    // Diez días de 22: la primera barra mide cerca del 45 % y arranca tras el día de margen.
    expect($gantt['rows'][0]['left'])->toBe(round(1 / 22 * 100, 2))
        ->and($gantt['rows'][0]['width'])->toBe(round(10 / 22 * 100, 2))
        ->and($gantt['rows'][1]['left'])->toBeGreaterThan($gantt['rows'][0]['left']);
});

it('presenta un hito como marca de una sola fecha y no como barra', function (): void {
    $gantt = GanttBuilder::build([
        ganttRow('a', 'A', '2027-02-01', '2027-02-10'),
        ganttRow('h', 'Entrega', '2027-02-10', '2027-02-10', ['a'], true, 2),
    ]);

    expect($gantt['rows'][1]['is_milestone'])->toBeTrue()
        ->and($gantt['rows'][1]['width'])->toBe(0.0)
        ->and($gantt['rows'][0]['is_milestone'])->toBeFalse();
});

it('conserva fechas, duración y predecesoras de cada fila en texto', function (): void {
    $gantt = GanttBuilder::build([
        ganttRow('a', 'Diseño', '2027-02-01', '2027-02-10'),
        ganttRow('b', 'Desarrollo', '2027-02-11', '2027-02-20', ['a'], false, 2),
    ]);

    expect($gantt['rows'][1]['name'])->toBe('Desarrollo')
        ->and($gantt['rows'][1]['start']->toDateString())->toBe('2027-02-11')
        ->and($gantt['rows'][1]['duration'])->toBe(10)
        ->and($gantt['rows'][1]['predecessors'])->toBe(['Diseño']);
});

it('ordena las filas por Activity.order y las conexiones apuntan a esas filas', function (): void {
    $gantt = GanttBuilder::build([
        ganttRow('b', 'B', '2027-02-11', '2027-02-20', ['a'], false, 2),
        ganttRow('a', 'A', '2027-02-01', '2027-02-10', [], false, 1),
    ]);

    expect(array_column($gantt['rows'], 'id'))->toBe(['a', 'b'])
        ->and($gantt['links'])->toBe([['from' => 0, 'to' => 1]]);
});

it('marca el eje por semanas en cronogramas cortos y por meses en los largos', function (): void {
    $corto = GanttBuilder::build([ganttRow('a', 'A', '2027-02-01', '2027-03-15')]);
    $largo = GanttBuilder::build([ganttRow('a', 'A', '2027-02-01', '2027-12-15')]);

    expect($corto['scale'])->toBe('week')
        ->and(count($corto['ticks']))->toBeGreaterThanOrEqual(6)
        ->and($largo['scale'])->toBe('month')
        ->and(array_column($largo['ticks'], 'label')[0])->toBe('feb 2027');
});

it('devuelve un diagrama vacío sin actividades', function (): void {
    $gantt = GanttBuilder::build([]);

    expect($gantt['rows'])->toBe([])
        ->and($gantt['links'])->toBe([])
        ->and($gantt['days'])->toBe(0);
});
