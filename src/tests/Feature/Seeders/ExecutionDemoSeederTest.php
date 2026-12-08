<?php

use App\Enums\Phase;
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
