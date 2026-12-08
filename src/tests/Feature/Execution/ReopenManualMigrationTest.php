<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec007Collections();
    $this->manager = User::factory()->manager()->create();
});

function runExecutionReopenMigration(): void
{
    $migration = require database_path('migrations/2026_12_10_000002_reopen_spec007_manual_deliverables.php');
    $migration->up();
}

it('reabre task_board y actuals_log completados a mano en proyectos Activos en Ejecución', function (): void {
    $project = executionProject($this->manager, ['task_board' => 'completed', 'actuals_log' => 'completed', 'issue_log' => 'completed']);

    runExecutionReopenMigration();

    expect(executionStatuses($project))->toBe([
        'task_board' => 'pending',
        'actuals_log' => 'pending',
        'issue_log' => 'completed',
        'client_acceptance' => 'pending',
    ]);

    $entries = AuditLog::query()->where('action', 'deliverable.reopened')->get();
    expect($entries)->toHaveCount(2)
        ->and($entries->pluck('actor_id')->unique()->all())->toBe([null]);
});

it('no toca otras fases, proyectos no Activos ni lo que está pendiente', function (): void {
    $planning = executionProject($this->manager, ['task_board' => 'completed'], ProjectStatus::Active, Phase::Planning);
    $monitoring = executionProject($this->manager, ['actuals_log' => 'completed'], ProjectStatus::Active, Phase::MonitoringControl);
    $paused = executionProject($this->manager, ['task_board' => 'completed'], ProjectStatus::Paused);
    executionProject($this->manager);

    runExecutionReopenMigration();

    expect(executionStatuses($planning)['task_board'])->toBe('completed')
        ->and(executionStatuses($monitoring)['actuals_log'])->toBe('completed')
        ->and(executionStatuses($paused)['task_board'])->toBe('completed')
        ->and(AuditLog::query()->count())->toBe(0);
});

it('es idempotente', function (): void {
    executionProject($this->manager, ['task_board' => 'completed', 'actuals_log' => 'completed']);

    runExecutionReopenMigration();
    runExecutionReopenMigration();

    expect(AuditLog::query()->where('action', 'deliverable.reopened')->count())->toBe(2);
});
