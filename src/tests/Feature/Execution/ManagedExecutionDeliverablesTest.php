<?php

use App\Data\Evidence;
use App\Exceptions\Phases\DeliverableManagedByArtifact;
use App\Models\Project;
use App\Models\User;
use App\Services\DeliverableService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec007Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->service = app(DeliverableService::class);
    $this->project = executionProject($this->manager);
});

function executionDeliverableId(Project $project, string $key): string
{
    return (string) collect($project->fresh()->deliverables)->firstWhere('key', $key)['id'];
}

it('no deja completar a mano el tablero ni los registros', function (string $key, string $artifact): void {
    expect(fn () => $this->service->complete($this->project, executionDeliverableId($this->project, $key), Evidence::link('https://ejemplo.test'), null, $this->manager))
        ->toThrow(DeliverableManagedByArtifact::class, "Este entregable se completa desde {$artifact}.");

    expect(executionStatuses($this->project)[$key])->toBe('pending');
})->with([
    ['task_board', 'el tablero de la ejecución'],
    ['actuals_log', 'los registros de trabajo de la ejecución'],
    ['issue_log', 'el registro de incidentes de la ejecución'],
    ['client_acceptance', 'los entregables de la ejecución'],
]);

it('no deja reabrirlos a mano', function (string $key): void {
    $project = executionProject($this->manager, [$key => 'completed']);

    expect(fn () => $this->service->reopen($project, executionDeliverableId($project, $key), $this->manager))
        ->toThrow(DeliverableManagedByArtifact::class);

    expect(executionStatuses($project)[$key])->toBe('completed');
})->with(['task_board', 'actuals_log', 'issue_log', 'client_acceptance']);

it('completeByKey y reopenByKey siguen siendo la vía de los artefactos', function (string $key): void {
    expect($this->service->completeByKey($this->project, $key, Evidence::link('https://ejemplo.test/doc'), $this->manager))->toBeTrue()
        ->and(executionStatuses($this->project)[$key])->toBe('completed')
        ->and($this->service->reopenByKey($this->project->fresh(), $key, $this->manager))->toBeTrue();
})->with(['task_board', 'actuals_log', 'issue_log', 'client_acceptance']);

it('la pestaña de Ejecución enlaza al tablero y a los registros y no ofrece "Marcar como completo" en ellos', function (): void {
    $this->actingAs($this->manager)
        ->get(route('projects.phase', [$this->project, 'execution']))
        ->assertOk()
        ->assertSee('Ir al tablero')
        ->assertSee('Ir a los registros')
        ->assertSee('Ir a los incidentes')
        ->assertSee('Ir a los entregables')
        ->assertDontSee('Marcar como completo')
        ->assertSee(route('tasks.index', $this->project), false)
        ->assertSee(route('worklogs.index', $this->project), false)
        ->assertSee(route('incidents.index', $this->project), false)
        ->assertSee(route('deliveries.index', $this->project), false);
});
