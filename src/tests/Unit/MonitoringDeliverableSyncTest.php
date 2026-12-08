<?php

use App\Enums\ChangeRequestStatus;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\ChangeDeclaration;
use App\Models\ChangeRequest;
use App\Models\EvmSnapshot;
use App\Models\LessonLearned;
use App\Models\Risk;
use App\Models\User;
use App\Services\MonitoringDeliverableSync;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec008Collections();
});

it('completa y reabre los tres entregables de Seguimiento y control según sus artefactos de forma idempotente', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $sync = app(MonitoringDeliverableSync::class);

    $sync->sync($project, $manager);
    expect(monitoringStatuses($project))->toBe([
        'earned_value_report' => 'pending',
        'change_log' => 'pending',
        'risk_followup' => 'pending',
    ]);

    EvmSnapshot::factory()->forProject($project)->create();
    ChangeDeclaration::query()->create([
        'project_id' => $project->getProjectId(),
        'declared_by' => (string) $manager->getKey(),
        'declared_at' => now(),
    ]);
    Risk::factory()->forProject($project)->create([
        'status' => 'monitoring',
        'last_reviewed_at' => now(),
        'followups' => [['id' => 'f1', 'new_status' => 'monitoring']],
    ]);
    $lesson = LessonLearned::factory()->forProject($project)->create();

    $sync->sync($project->fresh(), $manager);
    expect(monitoringStatuses($project))->toBe([
        'earned_value_report' => 'completed',
        'change_log' => 'completed',
        'risk_followup' => 'completed',
    ]);

    $auditCount = AuditLog::query()->count();
    $sync->sync($project->fresh(), $manager);
    expect(AuditLog::query()->count())->toBe($auditCount);

    // Una solicitud pendiente reabre change_log y borrar la última lección reabre risk_followup.
    ChangeRequest::factory()->forProject($project)->create(['status' => ChangeRequestStatus::Pending->value]);
    $lesson->delete();

    $sync->sync($project->fresh(), $manager);
    expect(monitoringStatuses($project))->toBe([
        'earned_value_report' => 'completed',
        'change_log' => 'pending',
        'risk_followup' => 'pending',
    ]);
});

it('no modifica entregables si el proyecto no está activo en Seguimiento y control', function (Phase $phase, ProjectStatus $status): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager, status: $status, phase: $phase);
    EvmSnapshot::factory()->forProject($project)->create();

    app(MonitoringDeliverableSync::class)->sync($project, $manager);

    expect(monitoringStatuses($project)['earned_value_report'])->toBe('pending');
})->with([
    'en ejecución' => [Phase::Execution, ProjectStatus::Active],
    'en cierre' => [Phase::Closing, ProjectStatus::Active],
    'pausado' => [Phase::MonitoringControl, ProjectStatus::Paused],
]);
