<?php

use App\Enums\Phase;
use App\Models\DeliveryItem;
use App\Models\Incident;
use App\Models\Project;
use App\Models\Task;
use App\Models\WorkLog;
use Database\Seeders\DemoProjectSeeder;
use Database\Seeders\ExecutionDemoSeeder;
use Database\Seeders\UserSeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec007Collections();
    (new UserSeeder)->run();
    seedProjectCatalogs();
    (new DemoProjectSeeder)->run();
});

function executionDemo(string $name): Project
{
    return Project::query()->where('name', $name)->firstOrFail();
}

function demoTasks(Project $project): array
{
    return Task::query()->where('project_id', (string) $project->getKey())->get()->all();
}

it('el proyecto en Ejecución recibe tareas en varios estados y registros de trabajo', function (): void {
    $project = executionDemo('Sistema de tutorías académicas');
    $statuses = collect(demoTasks($project))->pluck('status.value')->unique();

    expect($project->current_phase)->toBe(Phase::Execution)
        ->and($statuses->count())->toBeGreaterThanOrEqual(3)
        ->and($statuses)->toContain('done')
        ->and($statuses)->toContain('todo')
        ->and(WorkLog::query()->where('project_id', (string) $project->getKey())->count())->toBeGreaterThanOrEqual(3)
        ->and(executionStatuses($project)['task_board'])->toBe('completed')
        ->and(executionStatuses($project)['actuals_log'])->toBe('completed');
});

it('los proyectos que ya pasaron por Ejecución tienen todas sus tareas Hechas con registros', function (): void {
    foreach (['Migración del ERP financiero', 'Repositorio de tesis digitales'] as $name) {
        $project = executionDemo($name);
        $tasks = demoTasks($project);

        expect($tasks)->not->toBeEmpty()
            ->and(collect($tasks)->pluck('status.value')->unique()->all())->toBe(['done'])
            ->and(collect($tasks)->pluck('progress')->unique()->all())->toBe([100])
            ->and(WorkLog::query()->where('project_id', (string) $project->getKey())->count())->toBeGreaterThanOrEqual(count($tasks))
            ->and(executionStatuses($project)['task_board'])->toBe('completed')
            ->and(executionStatuses($project)['actuals_log'])->toBe('completed');
    }
});

it('Inicio y Planificación no reciben nada', function (): void {
    foreach (['Portal de matrículas en línea', 'App móvil de biblioteca'] as $name) {
        expect(demoTasks(executionDemo($name)))->toBeEmpty();
    }
});

it('los registros no tienen fechas futuras y suman montos enteros', function (): void {
    foreach (WorkLog::all() as $log) {
        expect($log->worked_on->isFuture())->toBeFalse()
            ->and($log->amount_cents)->toBeInt()->toBeGreaterThan(0)
            ->and($log->hours)->toBeGreaterThan(0.0);
    }
});

it('una segunda ejecución no duplica y completa una base ya sembrada sin tareas', function (): void {
    $tasks = Task::query()->count();
    $logs = WorkLog::query()->count();

    (new ExecutionDemoSeeder)->run();
    expect([Task::query()->count(), WorkLog::query()->count()])->toBe([$tasks, $logs]);

    Task::query()->delete();
    WorkLog::query()->delete();
    (new ExecutionDemoSeeder)->run();
    (new ExecutionDemoSeeder)->run();

    expect([Task::query()->count(), WorkLog::query()->count()])->toBe([$tasks, $logs]);
});

it('los proyectos que pasaron por Ejecución tienen incidentes resueltos y entregables aceptados', function (): void {
    foreach (['Migración del ERP financiero', 'Repositorio de tesis digitales'] as $name) {
        $project = executionDemo($name);
        $id = (string) $project->getKey();
        $incidents = Incident::query()->where('project_id', $id)->get();
        $deliveries = DeliveryItem::query()->where('project_id', $id)->get();

        expect($incidents)->not->toBeEmpty()
            ->and($incidents->pluck('status.value')->unique()->all())->toBe(['resolved'])
            ->and($incidents->pluck('resolution')->filter()->count())->toBe($incidents->count())
            ->and($deliveries)->not->toBeEmpty()
            ->and($deliveries->pluck('status.value')->unique()->all())->toBe(['accepted'])
            ->and(executionStatuses($project)['issue_log'])->toBe('completed')
            ->and(executionStatuses($project)['client_acceptance'])->toBe('completed');
    }
});

it('el proyecto en Ejecución tiene un incidente abierto, entregables sin aceptar y uno rechazado con su historial', function (): void {
    $project = executionDemo('Sistema de tutorías académicas');
    $id = (string) $project->getKey();
    $deliveries = DeliveryItem::query()->where('project_id', $id)->get();

    expect(Incident::query()->where('project_id', $id)->where('status', 'open')->count())->toBe(1)
        ->and($deliveries->pluck('status.value')->all())->not->toContain('accepted')
        ->and($deliveries->flatMap(fn ($delivery) => collect($delivery->history)->pluck('kind'))->all())->toContain('rejected')
        ->and(executionStatuses($project)['issue_log'])->toBe('pending')
        ->and(executionStatuses($project)['client_acceptance'])->toBe('pending');
});

it('Inicio y Planificación no reciben incidentes ni entregas', function (): void {
    foreach (['Portal de matrículas en línea', 'App móvil de biblioteca'] as $name) {
        $id = (string) executionDemo($name)->getKey();

        expect(Incident::query()->where('project_id', $id)->count())->toBe(0)
            ->and(DeliveryItem::query()->where('project_id', $id)->count())->toBe(0);
    }
});

it('completa incidentes y entregas de una base sembrada con el PR 1 sin duplicar', function (): void {
    $incidents = Incident::query()->count();
    $deliveries = DeliveryItem::query()->count();

    Incident::query()->delete();
    DeliveryItem::query()->delete();
    (new ExecutionDemoSeeder)->run();
    (new ExecutionDemoSeeder)->run();

    expect([Incident::query()->count(), DeliveryItem::query()->count()])->toBe([$incidents, $deliveries]);
});
