<?php

use App\Exceptions\Planning\InvalidSchedule;
use App\Services\Planning\ScheduleRules;
use Illuminate\Support\Carbon;

/**
 * @return array<string, mixed>
 */
function row(string $id, string $name, string $start, string $end, array $predecessors = [], array $extra = []): array
{
    return planActivity(array_merge([
        'id' => $id,
        'name' => $name,
        'start' => Carbon::parse($start),
        'end' => Carbon::parse($end),
        'predecessor_ids' => $predecessors,
    ], $extra));
}

it('rechaza un fin anterior al inicio (Activity.end)', function (): void {
    expect(fn () => ScheduleRules::validate([], row('a', 'A', '2027-02-10', '2027-02-09')))
        ->toThrow(InvalidSchedule::class);
});

it('exige una sola fecha en un hito (Activity.is_milestone)', function (): void {
    expect(fn () => ScheduleRules::validate([], row('h', 'Hito', '2027-02-10', '2027-02-12', [], ['is_milestone' => true])))
        ->toThrow(InvalidSchedule::class);

    ScheduleRules::validate([], row('h', 'Hito', '2027-02-10', '2027-02-10', [], ['is_milestone' => true]));
    expect(true)->toBeTrue();
});

it('permite empezar el mismo día en que termina la predecesora', function (): void {
    $a = row('a', 'Diseño', '2027-02-01', '2027-02-10');

    ScheduleRules::validate([$a], row('b', 'Desarrollo', '2027-02-10', '2027-02-20', ['a']));
    expect(true)->toBeTrue();
});

it('rechaza empezar antes de que termine la predecesora y nombra la dependencia', function (): void {
    $a = row('a', 'Diseño', '2027-02-01', '2027-02-10');

    expect(fn () => ScheduleRules::validate([$a], row('b', 'Desarrollo', '2027-02-09', '2027-02-20', ['a'])))
        ->toThrow(InvalidSchedule::class, 'Diseño');
});

it('rechaza una predecesora que es la propia actividad, repetida o inexistente', function (): void {
    $a = row('a', 'Diseño', '2027-02-01', '2027-02-10');

    expect(fn () => ScheduleRules::validate([$a], row('b', 'B', '2027-02-11', '2027-02-12', ['b'])))->toThrow(InvalidSchedule::class)
        ->and(fn () => ScheduleRules::validate([$a], row('b', 'B', '2027-02-11', '2027-02-12', ['a', 'a'])))->toThrow(InvalidSchedule::class)
        ->and(fn () => ScheduleRules::validate([$a], row('b', 'B', '2027-02-11', '2027-02-12', ['fantasma'])))->toThrow(InvalidSchedule::class);
});

it('rechaza una dependencia que forma un ciclo, directo o indirecto', function (): void {
    $a = row('a', 'A', '2027-02-01', '2027-02-05');
    $b = row('b', 'B', '2027-02-06', '2027-02-10', ['a']);
    $c = row('c', 'C', '2027-02-11', '2027-02-15', ['b']);

    // A pasaría a depender de B (ciclo directo) y de C (ciclo indirecto).
    expect(fn () => ScheduleRules::validate([$b, $c], row('a', 'A', '2027-02-20', '2027-02-25', ['b'])))
        ->toThrow(InvalidSchedule::class, 'ciclo')
        ->and(fn () => ScheduleRules::validate([$b, $c], row('a', 'A', '2027-02-20', '2027-02-25', ['c'])))
        ->toThrow(InvalidSchedule::class, 'ciclo');
});

it('rechaza mover una actividad si rompe la dependencia de una sucesora y la nombra', function (): void {
    $sucesora = row('s', 'Pruebas', '2027-02-11', '2027-02-20', ['x']);

    expect(fn () => ScheduleRules::validate([$sucesora], row('x', 'Desarrollo', '2027-02-01', '2027-02-15')))
        ->toThrow(InvalidSchedule::class, 'Pruebas');

    ScheduleRules::validate([$sucesora], row('x', 'Desarrollo', '2027-02-01', '2027-02-11'));
    expect(true)->toBeTrue();
});

it('indica qué actividades son sucesoras de otra', function (): void {
    $a = row('a', 'A', '2027-02-01', '2027-02-05');
    $b = row('b', 'B', '2027-02-06', '2027-02-10', ['a']);
    $c = row('c', 'C', '2027-02-11', '2027-02-15', ['a', 'b']);

    expect(array_column(ScheduleRules::successorsOf([$a, $b, $c], 'a'), 'id'))->toBe(['b', 'c'])
        ->and(ScheduleRules::successorsOf([$a, $b, $c], 'c'))->toBe([]);
});

it('avisa de las fechas fuera del proyecto y de las actividades sin alcance sin impedir guardar', function (): void {
    $enRango = row('a', 'En rango', '2027-02-01', '2027-02-10', [], ['scope_item_id' => 'e1']);
    $antes = row('b', 'Antes', '2027-01-15', '2027-02-01', [], ['scope_item_id' => 'e1']);
    $despues = row('c', 'Después', '2027-02-20', '2027-04-01', [], ['scope_item_id' => 'e1']);
    $sinAlcance = row('d', 'Sin alcance', '2027-02-02', '2027-02-03');

    $warnings = ScheduleRules::warnings(
        [$enRango, $antes, $despues, $sinAlcance],
        Carbon::parse('2027-02-01'),
        Carbon::parse('2027-03-31'),
    );

    expect(collect($warnings)->map(fn (array $w): string => $w['activity_id'].':'.$w['type'])->all())
        ->toBe(['b:out_of_range', 'c:out_of_range', 'd:no_scope']);
    expect($warnings[0]['message'])->toContain('Antes');
});
