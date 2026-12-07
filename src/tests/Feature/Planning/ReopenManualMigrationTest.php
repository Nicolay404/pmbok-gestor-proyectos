<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    $this->manager = User::factory()->manager()->create();
    $this->allCompleted = array_fill_keys(
        ['development_approach', 'scope_wbs', 'schedule', 'cost_baseline', 'raci_matrix', 'risk_register', 'communications_plan', 'quality_criteria'],
        'completed',
    );
});

function runPlanningReopenMigration(): void
{
    $migration = require database_path('migrations/2026_12_09_000002_reopen_spec006_planning_deliverables.php');
    $migration->up();
}

it('reabre las 4 claves completadas a mano en proyectos Activos en Planificación (FR-024a)', function (): void {
    $project = planningProject($this->manager, $this->allCompleted);

    runPlanningReopenMigration();

    expect(planningStatuses($project))->toBe([
        'development_approach' => 'pending',
        'scope_wbs' => 'pending',
        'schedule' => 'pending',
        'cost_baseline' => 'pending',
        'raci_matrix' => 'completed',
        'risk_register' => 'completed',
        'communications_plan' => 'completed',
        'quality_criteria' => 'completed',
    ]);

    $entries = AuditLog::query()->where('action', 'deliverable.reopened')->get();
    expect($entries)->toHaveCount(4)
        ->and($entries->pluck('actor_id')->unique()->all())->toBe([null]);
});

it('no toca proyectos fuera de Planificación ni los que no están Activos', function (): void {
    $execution = planningProject($this->manager, $this->allCompleted);
    $execution->update(['current_phase' => Phase::Execution->value]);
    $paused = planningProject($this->manager, $this->allCompleted, ProjectStatus::Paused);

    runPlanningReopenMigration();

    expect(collect($execution->fresh()->deliverables)->pluck('status')->unique()->all())->toBe(['completed'])
        ->and(planningStatuses($paused))->each->toBe('completed')
        ->and(AuditLog::query()->count())->toBe(0);
});

it('es idempotente', function (): void {
    planningProject($this->manager, $this->allCompleted);

    runPlanningReopenMigration();
    runPlanningReopenMigration();

    expect(AuditLog::query()->where('action', 'deliverable.reopened')->count())->toBe(4);
});

function runRegisterReopenMigration(): void
{
    $migration = require database_path('migrations/2026_12_09_000004_reopen_spec006_register_deliverables.php');
    $migration->up();
}

it('la migración de la parte P2 reabre raci_matrix, risk_register, communications_plan y quality_criteria (FR-024a)', function (): void {
    $project = planningProject($this->manager, $this->allCompleted);

    runRegisterReopenMigration();

    expect(planningStatuses($project))->toBe([
        'development_approach' => 'completed',
        'scope_wbs' => 'completed',
        'schedule' => 'completed',
        'cost_baseline' => 'completed',
        'raci_matrix' => 'pending',
        'risk_register' => 'pending',
        'communications_plan' => 'pending',
        'quality_criteria' => 'pending',
    ]);

    $entries = AuditLog::query()->where('action', 'deliverable.reopened')->get();
    expect($entries)->toHaveCount(4)
        ->and($entries->pluck('actor_id')->unique()->all())->toBe([null]);
});

it('la migración de P2 no toca otras fases ni proyectos no Activos y es idempotente', function (): void {
    $execution = planningProject($this->manager, $this->allCompleted);
    $execution->update(['current_phase' => Phase::Execution->value]);
    $paused = planningProject($this->manager, $this->allCompleted, ProjectStatus::Paused);
    planningProject($this->manager, $this->allCompleted);

    runRegisterReopenMigration();
    runRegisterReopenMigration();

    expect(collect($execution->fresh()->deliverables)->pluck('status')->unique()->all())->toBe(['completed'])
        ->and(planningStatuses($paused))->each->toBe('completed')
        ->and(AuditLog::query()->where('action', 'deliverable.reopened')->count())->toBe(4);
});
