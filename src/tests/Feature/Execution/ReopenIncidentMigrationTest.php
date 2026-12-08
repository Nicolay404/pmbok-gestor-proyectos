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

function runIncidentReopenMigration(): void
{
    $migration = require database_path('migrations/2026_12_11_000002_reopen_spec007_incident_deliverables.php');
    $migration->up();
}

it('reabre issue_log y client_acceptance completados a mano en proyectos Activos en Ejecución', function (): void {
    $project = executionProject($this->manager, ['task_board' => 'completed', 'actuals_log' => 'completed', 'issue_log' => 'completed', 'client_acceptance' => 'completed']);

    runIncidentReopenMigration();

    expect(executionStatuses($project))->toBe([
        'task_board' => 'completed',
        'actuals_log' => 'completed',
        'issue_log' => 'pending',
        'client_acceptance' => 'pending',
    ]);

    $entries = AuditLog::query()->where('action', 'deliverable.reopened')->get();
    expect($entries)->toHaveCount(2)
        ->and($entries->pluck('actor_id')->unique()->all())->toBe([null]);
});

it('no toca otras fases, proyectos no Activos ni lo que está pendiente', function (): void {
    $all = ['issue_log' => 'completed', 'client_acceptance' => 'completed'];
    $planning = executionProject($this->manager, $all, ProjectStatus::Active, Phase::Planning);
    $monitoring = executionProject($this->manager, $all, ProjectStatus::Active, Phase::MonitoringControl);
    $paused = executionProject($this->manager, $all, ProjectStatus::Paused);
    executionProject($this->manager);

    runIncidentReopenMigration();

    expect(executionStatuses($planning)['issue_log'])->toBe('completed')
        ->and(executionStatuses($monitoring)['client_acceptance'])->toBe('completed')
        ->and(executionStatuses($paused)['issue_log'])->toBe('completed')
        ->and(AuditLog::query()->count())->toBe(0);
});

it('es idempotente', function (): void {
    executionProject($this->manager, ['issue_log' => 'completed', 'client_acceptance' => 'completed']);

    runIncidentReopenMigration();
    runIncidentReopenMigration();

    expect(AuditLog::query()->where('action', 'deliverable.reopened')->count())->toBe(2);
});
