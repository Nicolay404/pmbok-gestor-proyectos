<?php

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Enums\RiskStatus;
use App\Models\ChangeRequest;
use App\Models\LessonLearned;
use App\Models\Risk;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec008Collections();
    seedProjectCatalogs();
});

it('bloquea con 403 a un gerente ajeno en todas las rutas de lectura y escritura de seguimiento', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $project = monitoringProject($owner);
    $risk = Risk::factory()->forProject($project)->create();
    $lesson = LessonLearned::factory()->forProject($project)->create();
    $change = ChangeRequest::factory()->forProject($project)->create();

    foreach ([
        route('monitoring.show', $project),
        route('evm.index', $project),
        route('changes.index', $project),
        route('monitoring.baselines', $project),
        route('risk-tracking.index', $project),
        route('lessons.index', $project),
    ] as $url) {
        $this->actingAs($other)->get($url)->assertForbidden();
    }

    $this->actingAs($other)->post(route('evm.store', $project), ['cut_off_date' => '2026-01-10'])->assertForbidden();
    $this->actingAs($other)->post(route('changes.none', $project))->assertForbidden();
    $this->actingAs($other)->post(route('changes.decide', [$project, $change]), ['decision' => 'reject'])->assertForbidden();
    $this->actingAs($other)->post(route('risk-tracking.store', [$project, $risk]), ['status' => RiskStatus::Monitoring->value])->assertForbidden();
    $this->actingAs($other)->delete(route('lessons.destroy', [$project, $lesson]))->assertForbidden();
});

it('permite lectura al Superadmin pero bloquea con 403 todas las mutaciones de seguimiento', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $risk = Risk::factory()->forProject($project)->create();
    $lesson = LessonLearned::factory()->forProject($project)->create();

    foreach ([
        route('monitoring.show', $project),
        route('evm.index', $project),
        route('changes.index', $project),
        route('monitoring.baselines', $project),
        route('risk-tracking.index', $project),
        route('lessons.index', $project),
    ] as $url) {
        $this->actingAs($superadmin)->get($url)->assertOk();
    }

    $this->actingAs($superadmin)->post(route('evm.store', $project), ['cut_off_date' => '2026-01-10'])->assertForbidden();
    $this->actingAs($superadmin)->post(route('changes.none', $project))->assertForbidden();
    $this->actingAs($superadmin)->post(route('risk-tracking.store', [$project, $risk]), ['status' => RiskStatus::Monitoring->value])->assertForbidden();
    $this->actingAs($superadmin)->post(route('lessons.store', $project), [
        'title' => 'No permitida',
        'domain' => PerformanceDomain::Measurement->value,
        'phase' => Phase::MonitoringControl->value,
        'category' => LessonCategory::Positive->value,
        'situation' => 'Intento de escritura de PMO.',
        'recommendation' => 'Debe ser bloqueado.',
        'recorded_on' => '2026-02-10',
    ])->assertForbidden();
    $this->actingAs($superadmin)->delete(route('lessons.destroy', [$project, $lesson]))->assertForbidden();
});

it('responde 404 cuando se mezclan recursos de otro proyecto y 403 al escribir en proyecto no activo', function (): void {
    $manager = User::factory()->create();
    $projectA = monitoringProject($manager);
    $projectB = monitoringProject($manager);
    $paused = monitoringProject($manager, status: ProjectStatus::Paused);

    $lessonA = LessonLearned::factory()->forProject($projectA)->create();
    $changeA = ChangeRequest::factory()->forProject($projectA)->create();

    $this->actingAs($manager)->delete(route('lessons.destroy', [$projectB, $lessonA]))->assertNotFound();
    $this->actingAs($manager)->post(route('changes.decide', [$projectB, $changeA]), ['decision' => 'reject'])->assertNotFound();

    $this->actingAs($manager)->get(route('monitoring.show', $paused))->assertOk();
    $this->actingAs($manager)->post(route('changes.none', $paused))->assertForbidden();
});
