<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    $this->manager = User::factory()->manager()->create();
});

function runReopenMigration(): void
{
    $migration = require database_path('migrations/2026_12_08_000002_reopen_spec004_initiation_deliverables.php');
    $migration->up();
}

it('reabre los entregables de Inicio completados a mano en proyectos Activos en Inicio (FR-016a, R6)', function (): void {
    $project = initiationProject($this->manager, 'completed');

    runReopenMigration();

    expect(initiationStatuses($project))->each->toBe('pending');

    $entries = AuditLog::query()->where('action', 'deliverable.reopened')->get();
    expect($entries)->toHaveCount(3)
        ->and($entries->pluck('actor_id')->unique()->all())->toBe([null]);
});

it('no toca proyectos fuera de Inicio ni proyectos que no están Activos', function (): void {
    $planning = initiationProject($this->manager, 'completed', Phase::Planning);
    $paused = initiationProject($this->manager, 'completed', projectStatus: ProjectStatus::Paused);

    runReopenMigration();

    expect(initiationStatuses($planning))->each->toBe('completed')
        ->and(initiationStatuses($paused))->each->toBe('completed')
        ->and(AuditLog::query()->count())->toBe(0);
});

it('es idempotente', function (): void {
    initiationProject($this->manager, 'completed');

    runReopenMigration();
    runReopenMigration();

    expect(AuditLog::query()->where('action', 'deliverable.reopened')->count())->toBe(3);
});
