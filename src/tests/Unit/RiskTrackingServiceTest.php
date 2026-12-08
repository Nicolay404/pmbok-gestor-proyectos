<?php

use App\Enums\RiskStatus;
use App\Models\AuditLog;
use App\Models\Risk;
use App\Models\User;
use App\Services\RiskTrackingService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec008Collections();
});

it('reutiliza riesgos de planificación, registra disparadores, actualiza estado y marca materialización con auditoría', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);

    $risk = Risk::factory()->forProject($project)->create([
        'description' => 'Retraso en la entrega de credenciales bancarias',
        'probability' => 3,
        'impact' => 4,
        'severity' => 12,
    ]);

    expect($risk->trackingStatus())->toBe(RiskStatus::Identified)
        ->and($risk->followupHistory())->toBe([]);

    $service = app(RiskTrackingService::class);

    $monitored = $service->recordFollowup($risk, [
        'status' => RiskStatus::Monitoring->value,
        'triggers' => 'Demora superior a 5 días en respuesta del banco.',
        'note' => 'Se realizó seguimiento semanal con el proveedor.',
        'probability' => 4,
        'impact' => 4,
    ], $manager);

    expect($monitored->trackingStatus())->toBe(RiskStatus::Monitoring)
        ->and($monitored->severity)->toBe(16)
        ->and($monitored->triggers)->toContain('Demora superior')
        ->and($monitored->followupHistory())->toHaveCount(1)
        ->and(AuditLog::query()->where('action', 'risk.followup_recorded')->exists())->toBeTrue();

    $materialized = $service->recordFollowup($monitored, [
        'status' => RiskStatus::Materialized->value,
        'triggers' => 'Vencimiento del plazo acordado sin credenciales.',
        'materialized_on' => '2026-02-15',
        'materialization_notes' => 'Se activó el plan de contingencia con ambiente simulado.',
        'note' => 'Riesgo materializado durante las pruebas.',
    ], $manager);

    expect($materialized->trackingStatus())->toBe(RiskStatus::Materialized)
        ->and($materialized->materialized_on->toDateString())->toBe('2026-02-15')
        ->and($materialized->materialization_notes)->toContain('plan de contingencia')
        ->and($materialized->followupHistory())->toHaveCount(2)
        ->and(AuditLog::query()->where('action', 'risk.materialized')->exists())->toBeTrue();

    $summary = $service->summaryFor($project);
    expect($summary['total'])->toBe(1)
        ->and($summary['by_status']['materialized'])->toBe(1)
        ->and($summary['high_open'])->toBe(1);
});
