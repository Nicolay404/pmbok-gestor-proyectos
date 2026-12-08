<?php

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Risk;
use App\Models\User;
use App\Services\LessonLearnedService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec008Collections();
});

it('crea, actualiza, filtra y elimina lecciones aprendidas auditando cada operación y sincronizando risk_followup', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    Risk::factory()->forProject($project)->create([
        'status' => 'monitoring',
        'last_reviewed_at' => now(),
        'followups' => [['id' => 'f1', 'new_status' => 'monitoring']],
    ]);

    $service = app(LessonLearnedService::class);

    $lesson = $service->create($project, [
        'title' => 'Cortes quincenales de valor ganado',
        'domain' => PerformanceDomain::Measurement->value,
        'phase' => Phase::MonitoringControl->value,
        'category' => LessonCategory::Positive->value,
        'situation' => 'Las mediciones cada quince días permitieron detectar una desviación temprana.',
        'recommendation' => 'Mantener cadencia quincenal en proyectos de integración financiera.',
        'recorded_on' => '2026-02-10',
    ], $manager);

    expect($lesson->title)->toBe('Cortes quincenales de valor ganado')
        ->and($lesson->domain)->toBe(PerformanceDomain::Measurement)
        ->and($lesson->category)->toBe(LessonCategory::Positive)
        ->and(monitoringStatuses($project)['risk_followup'])->toBe('completed')
        ->and(AuditLog::query()->where('action', 'lesson_learned.created')->exists())->toBeTrue();

    $updated = $service->update($lesson, [
        'title' => 'Cortes quincenales de EVM',
        'domain' => PerformanceDomain::Uncertainty->value,
        'phase' => Phase::MonitoringControl->value,
        'category' => LessonCategory::Improvement->value,
        'situation' => 'Se ajustó el enfoque para cruzar desvíos con riesgos activos.',
        'recommendation' => 'Revisar disparadores en la misma reunión de corte EVM.',
        'recorded_on' => '2026-02-12',
    ], $manager);

    expect($updated->domain)->toBe(PerformanceDomain::Uncertainty)
        ->and($service->forProject($project, domain: PerformanceDomain::Uncertainty->value))->toHaveCount(1)
        ->and($service->forProject($project, category: LessonCategory::Positive->value))->toHaveCount(0)
        ->and(AuditLog::query()->where('action', 'lesson_learned.updated')->exists())->toBeTrue();

    $service->delete($updated, $manager);

    expect($service->forProject($project))->toHaveCount(0)
        ->and(monitoringStatuses($project)['risk_followup'])->toBe('pending')
        ->and(AuditLog::query()->where('action', 'lesson_learned.deleted')->exists())->toBeTrue();
});
