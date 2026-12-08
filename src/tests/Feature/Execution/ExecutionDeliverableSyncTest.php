<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Services\ExecutionDeliverableSync;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec007Collections();
    seedProjectCatalogs();

    $this->sync = app(ExecutionDeliverableSync::class);
    $this->manager = User::factory()->manager()->create();
});

/**
 * @return array<string, mixed>
 */
function executionEvidenceOf(Project $project, string $key): array
{
    return collect($project->fresh()->deliverables)->firstWhere('key', $key)['evidence'];
}

it('deja task_board y actuals_log pendientes sin tareas ni registros (research R7)', function (): void {
    $project = executionProject($this->manager);

    $this->sync->sync($project, $this->manager);

    expect(executionStatuses($project))->toBe([
        'task_board' => 'pending',
        'actuals_log' => 'pending',
        'issue_log' => 'pending',
        'client_acceptance' => 'pending',
    ]);
});

it('completa task_board con una tarea y le deja el enlace al tablero como evidencia', function (): void {
    $project = executionProject($this->manager);
    createTaskFor($project);

    $this->sync->sync($project, $this->manager);

    expect(executionStatuses($project)['task_board'])->toBe('completed')
        ->and(executionStatuses($project)['actuals_log'])->toBe('pending')
        ->and(executionEvidenceOf($project, 'task_board')['url'])->toBe(url('/proyectos/'.$project->getKey().'/ejecucion/tablero'));
});

it('completa actuals_log con un registro de trabajo y le deja el enlace a los registros', function (): void {
    $project = executionProject($this->manager);
    createWorkLogFor(createTaskFor($project));

    $this->sync->sync($project, $this->manager);

    expect(executionStatuses($project)['actuals_log'])->toBe('completed')
        ->and(executionEvidenceOf($project, 'actuals_log')['url'])->toBe(url('/proyectos/'.$project->getKey().'/ejecucion/registros'));
});

it('vuelve a pendiente al eliminar la última tarea o el último registro', function (): void {
    $project = executionProject($this->manager);
    $task = createTaskFor($project);
    $log = createWorkLogFor($task);
    $this->sync->sync($project, $this->manager);

    $log->delete();
    $this->sync->sync($project->fresh(), $this->manager);
    expect(executionStatuses($project)['actuals_log'])->toBe('pending')
        ->and(executionStatuses($project)['task_board'])->toBe('completed');

    $task->delete();
    $this->sync->sync($project->fresh(), $this->manager);
    expect(executionStatuses($project)['task_board'])->toBe('pending');
});

it('es idempotente y no escribe en la auditoría si nada cambia', function (): void {
    $project = executionProject($this->manager);
    createTaskFor($project);

    $this->sync->sync($project, $this->manager);
    $before = AuditLog::query()->count();
    $this->sync->sync($project->fresh(), $this->manager);

    expect(AuditLog::query()->count())->toBe($before);
});

it('no actúa en Seguimiento y control ni con el proyecto no Activo', function (): void {
    $monitoring = executionProject($this->manager, [], ProjectStatus::Active, Phase::MonitoringControl);
    createTaskFor($monitoring);
    $this->sync->sync($monitoring, $this->manager);

    $paused = executionProject($this->manager, [], ProjectStatus::Paused);
    createTaskFor($paused);
    $this->sync->sync($paused, $this->manager);

    expect(executionStatuses($monitoring)['task_board'])->toBe('pending')
        ->and(executionStatuses($paused)['task_board'])->toBe('pending');
});
