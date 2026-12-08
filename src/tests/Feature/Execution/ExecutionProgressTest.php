<?php

use App\Models\User;
use App\Services\ExecutionProgress;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec007Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = executionProject($this->manager);
    $this->plan = executionPlanFor($this->project);
    $this->build = $this->plan->activities[0];
    $this->training = $this->plan->activities[1];
    $this->story = $this->plan->scope_items[1];
});

it('devuelve estructuras vacías y totales en 0 sin tareas', function (): void {
    $result = app(ExecutionProgress::class)->forProject($this->project);

    expect($result['tasks'])->toBe([])
        ->and($result['activities'])->toBe([])
        ->and($result['backlog_items'])->toBe([])
        ->and($result['unlinked'])->toBe(['tasks_count' => 0, 'hours' => 0.0, 'actual_cost_cents' => 0])
        ->and($result['totals'])->toBe(['tasks_count' => 0, 'hours' => 0.0, 'actual_cost_cents' => 0, 'progress' => 0.0]);
});

it('agrupa horas, costo y avance por tarea, actividad, backlog y sin vínculo', function (): void {
    $a = createTaskFor($this->project, ['name' => 'A', 'activity_id' => $this->build['id'], 'progress' => 100, 'status' => 'done']);
    $b = createTaskFor($this->project, ['name' => 'B', 'activity_id' => $this->build['id'], 'progress' => 50, 'status' => 'in_progress']);
    $c = createTaskFor($this->project, ['name' => 'C', 'backlog_item_id' => $this->story['id'], 'progress' => 20, 'status' => 'in_progress']);
    $d = createTaskFor($this->project, ['name' => 'D', 'progress' => 0]);

    createWorkLogFor($a, ['hours' => 2.0, 'amount_cents' => 1010]);
    createWorkLogFor($a, ['hours' => 1.25, 'amount_cents' => 2020]);
    createWorkLogFor($b, ['hours' => 4.0, 'amount_cents' => 500]);
    createWorkLogFor($c, ['hours' => 0.0, 'amount_cents' => 9900]);
    createWorkLogFor($d, ['hours' => 1.0, 'amount_cents' => 0]);

    $result = app(ExecutionProgress::class)->forProject($this->project);

    expect($result['tasks'][(string) $a->getKey()])->toMatchArray(['name' => 'A', 'status' => 'done', 'progress' => 100, 'activity_id' => $this->build['id'], 'hours' => 3.25, 'actual_cost_cents' => 3030])
        ->and($result['tasks'][(string) $d->getKey()])->toMatchArray(['hours' => 1.0, 'actual_cost_cents' => 0])
        ->and($result['activities'][$this->build['id']])->toBe(['progress' => 75.0, 'hours' => 7.25, 'actual_cost_cents' => 3530, 'tasks_count' => 2])
        ->and($result['backlog_items'][$this->story['id']])->toBe(['progress' => 20.0, 'hours' => 0.0, 'actual_cost_cents' => 9900, 'tasks_count' => 1])
        ->and($result['unlinked'])->toBe(['tasks_count' => 1, 'hours' => 1.0, 'actual_cost_cents' => 0])
        ->and($result['totals'])->toBe(['tasks_count' => 4, 'hours' => 8.25, 'actual_cost_cents' => 13430, 'progress' => 42.5]);
});

it('solo incluye las actividades con tareas y usa los ids estables del plan', function (): void {
    createTaskFor($this->project, ['activity_id' => $this->build['id']]);

    $result = app(ExecutionProgress::class)->forProject($this->project);

    expect(array_keys($result['activities']))->toBe([$this->build['id']])
        ->and($result['activities'])->not->toHaveKey($this->training['id']);
});

it('no mezcla tareas ni registros de otro proyecto', function (): void {
    $foreign = createTaskFor(executionProject($this->manager));
    createWorkLogFor($foreign, ['hours' => 5.0, 'amount_cents' => 100]);

    expect(app(ExecutionProgress::class)->forProject($this->project)['totals']['tasks_count'])->toBe(0);
});

it('muestra los totales de avance, horas y costo real en el resumen de Ejecución', function (): void {
    $task = createTaskFor($this->project, ['progress' => 50, 'status' => 'in_progress']);
    createWorkLogFor($task, ['hours' => 3.0, 'amount_cents' => 12345]);

    $this->actingAs($this->manager)->get(route('execution.show', $this->project))
        ->assertOk()->assertSee('50,0 %')->assertSee('3,00')->assertSee('US$ 123,45');
});
