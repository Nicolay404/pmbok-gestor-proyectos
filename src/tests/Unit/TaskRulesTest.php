<?php

use App\Enums\TaskStatus;
use App\Exceptions\Execution\InvalidTaskTransition;
use App\Services\Execution\TaskRules;
use Illuminate\Support\Carbon;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function taskRow(array $overrides = []): array
{
    return array_merge([
        'status' => TaskStatus::Todo,
        'progress' => 0,
        'actual_start' => null,
        'actual_end' => null,
    ], $overrides);
}

it('deja "Por hacer" en 0 % y borra las fechas reales (Task.progress, Task.actual_start, Task.actual_end)', function (): void {
    $today = Carbon::parse('2026-12-10');
    $row = taskRow(['status' => TaskStatus::InProgress, 'progress' => 40, 'actual_start' => Carbon::parse('2026-12-01'), 'actual_end' => null]);

    $result = TaskRules::transition($row, TaskStatus::Todo, 30, $today);

    expect($result['status'])->toBe(TaskStatus::Todo)
        ->and($result['progress'])->toBe(0)
        ->and($result['actual_start'])->toBeNull()
        ->and($result['actual_end'])->toBeNull();
});

it('pone 100 % y la fecha real de fin de hoy al pasar a "Hecha"', function (): void {
    $today = Carbon::parse('2026-12-10');
    $row = taskRow(['status' => TaskStatus::InReview, 'progress' => 90, 'actual_start' => Carbon::parse('2026-12-02')]);

    $result = TaskRules::transition($row, TaskStatus::Done, null, $today);

    expect($result['progress'])->toBe(100)
        ->and($result['actual_end']->toDateString())->toBe('2026-12-10')
        ->and($result['actual_start']->toDateString())->toBe('2026-12-02');
});

it('admite de 0 a 99 en "En curso" y "En revisión" y rechaza 100', function (TaskStatus $status, int $progress, bool $valid): void {
    $today = Carbon::parse('2026-12-10');
    $call = fn (): array => TaskRules::transition(taskRow(), $status, $progress, $today);

    if ($valid) {
        expect($call()['progress'])->toBe($progress);
    } else {
        expect($call)->toThrow(InvalidTaskTransition::class);
    }
})->with([
    'curso 0' => [TaskStatus::InProgress, 0, true],
    'curso 99' => [TaskStatus::InProgress, 99, true],
    'curso 100' => [TaskStatus::InProgress, 100, false],
    'revision 50' => [TaskStatus::InReview, 50, true],
    'revision 100' => [TaskStatus::InReview, 100, false],
    'curso -1' => [TaskStatus::InProgress, -1, false],
]);

it('conserva el avance actual con tope 99 cuando no se indica uno', function (): void {
    $today = Carbon::parse('2026-12-10');

    $kept = TaskRules::transition(taskRow(['status' => TaskStatus::InProgress, 'progress' => 55]), TaskStatus::InReview, null, $today);
    $capped = TaskRules::transition(taskRow(['status' => TaskStatus::Done, 'progress' => 100, 'actual_end' => $today]), TaskStatus::InProgress, null, $today);

    expect($kept['progress'])->toBe(55)
        ->and($capped['progress'])->toBe(99);
});

it('fija la fecha real de inicio al primer estado distinto de "Por hacer" y no la sobrescribe', function (): void {
    $first = Carbon::parse('2026-12-03');
    $later = Carbon::parse('2026-12-10');

    $started = TaskRules::transition(taskRow(), TaskStatus::InProgress, 10, $first);
    $again = TaskRules::transition($started, TaskStatus::InReview, 60, $later);

    expect($started['actual_start']->toDateString())->toBe('2026-12-03')
        ->and($again['actual_start']->toDateString())->toBe('2026-12-03');
});

it('borra la fecha real de fin al salir de "Hecha"', function (): void {
    $today = Carbon::parse('2026-12-10');
    $done = TaskRules::transition(taskRow(['status' => TaskStatus::InProgress, 'progress' => 70, 'actual_start' => Carbon::parse('2026-12-01')]), TaskStatus::Done, null, $today);

    $reopened = TaskRules::transition($done, TaskStatus::InProgress, 80, $today);

    expect($done['actual_end'])->not->toBeNull()
        ->and($reopened['actual_end'])->toBeNull();
});

it('fija ambas fechas reales en el salto de "Por hacer" a "Hecha"', function (): void {
    $today = Carbon::parse('2026-12-10');

    $result = TaskRules::transition(taskRow(), TaskStatus::Done, null, $today);

    expect($result['actual_start']->toDateString())->toBe('2026-12-10')
        ->and($result['actual_end']->toDateString())->toBe('2026-12-10')
        ->and($result['progress'])->toBe(100);
});

it('valida la coherencia entre estado y avance', function (): void {
    expect(fn () => TaskRules::validateCoherence(TaskStatus::Todo, 10))->toThrow(InvalidTaskTransition::class)
        ->and(fn () => TaskRules::validateCoherence(TaskStatus::Done, 99))->toThrow(InvalidTaskTransition::class)
        ->and(fn () => TaskRules::validateCoherence(TaskStatus::InProgress, 100))->toThrow(InvalidTaskTransition::class);

    TaskRules::validateCoherence(TaskStatus::Todo, 0);
    TaskRules::validateCoherence(TaskStatus::Done, 100);
    TaskRules::validateCoherence(TaskStatus::InReview, 99);

    expect(true)->toBeTrue();
});
