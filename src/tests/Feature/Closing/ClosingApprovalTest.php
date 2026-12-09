<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\ChangeRequest;
use App\Models\LessonLearned;
use App\Models\User;
use App\Services\ClosingDeliverableSync;
use App\Services\ClosingReportService;
use App\Services\DeliveryService;
use App\Services\LessonConsolidationService;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = closingProject($this->manager);
    $this->plan = executionPlanFor($this->project);
    createTaskFor($this->project, ['activity_id' => $this->plan->activities[0]['id'], 'status' => 'done', 'progress' => 100]);
    $this->sponsor = createStakeholderFor($this->project, ['name' => 'María Torres']);
});

function closingReady(object $test): void
{
    $deliveries = app(DeliveryService::class);
    $deliveries->present($test->project, $test->plan->scope_items[0]['id'], $test->manager);
    $deliveries->decide($test->project, $test->plan->scope_items[0]['id'], 'accepted', (string) $test->sponsor->getKey(), now(), null, $test->manager);
    app(ClosingReportService::class)->save($test->project, 'Resultado conforme.', $test->manager);
    LessonLearned::factory()->forProject($test->project)->create();
    app(LessonConsolidationService::class)->confirm($test->project, $test->manager);
}

function closingApproval(object $test, string $decision = 'approved'): TestResponse
{
    return $test->actingAs($test->manager)->post(route('phases.approve', $test->project), [
        'version' => $test->project->fresh()->version,
        'decision' => $decision,
        'stakeholder_id' => (string) $test->sponsor->getKey(),
        'approved_on' => now()->toDateString(),
        'comment' => $decision === 'approved' ? 'Cierre conforme.' : 'Falta ajustar el informe.',
    ]);
}

it('cierra el proyecto cuando todo se cumple y registra quién aprobó', function (): void {
    closingReady($this);

    closingApproval($this)->assertSessionHas('status');

    $project = $this->project->fresh();
    expect($project->status)->toBe(ProjectStatus::Closed)
        ->and($project->current_phase)->toBe(Phase::Closing)
        ->and(AuditLog::query()->where('action', 'project.phase_advanced')->count())->toBe(1);
});

it('bloquea el cierre con una entrega sin aceptar', function (): void {
    app(ClosingReportService::class)->save($this->project, 'Resultado conforme.', $this->manager);
    LessonLearned::factory()->forProject($this->project)->create();
    app(LessonConsolidationService::class)->confirm($this->project, $this->manager);

    closingApproval($this)->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Aceptación formal'));

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Active);
});

it('bloquea el cierre con una solicitud de cambio pendiente aunque el entregable estuviera completo', function (): void {
    closingReady($this);
    app(ClosingDeliverableSync::class)->sync($this->project, $this->manager);
    ChangeRequest::factory()->forProject($this->project)->create();

    closingApproval($this)->assertSessionHas('error');

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Active)
        ->and(closingStatuses($this->project)['formal_acceptance'])->toBe('pending');
});

it('bloquea el cierre sin informe final', function (): void {
    LessonLearned::factory()->forProject($this->project)->create();
    app(LessonConsolidationService::class)->confirm($this->project, $this->manager);

    closingApproval($this)->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Informe final'));

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Active);
});

it('bloquea el cierre sin consolidación de lecciones', function (): void {
    app(ClosingReportService::class)->save($this->project, 'Resultado conforme.', $this->manager);

    closingApproval($this)->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Lecciones aprendidas'));

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Active);
});

it('bloquea el cierre si se añadió una lección después de confirmar', function (): void {
    closingReady($this);
    LessonLearned::factory()->forProject($this->project)->create();

    closingApproval($this)->assertSessionHas('error');

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Active);
});

it('registra el rechazo, conserva la fase y permite reintentar', function (): void {
    closingReady($this);

    closingApproval($this, 'rejected')->assertSessionHas('status');

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Active)
        ->and(AuditLog::query()->where('action', 'project.phase_rejected')->count())->toBe(1);

    closingApproval($this)->assertSessionHas('status');

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Closed);
});

it('rechaza una aprobación hecha con una versión desactualizada y una segunda tras cerrar', function (): void {
    closingReady($this);
    $stale = $this->project->fresh()->version;
    closingApproval($this, 'rejected');

    $payload = [
        'version' => $stale,
        'decision' => 'approved',
        'stakeholder_id' => (string) $this->sponsor->getKey(),
        'approved_on' => now()->toDateString(),
        'comment' => 'Segundo intento.',
    ];

    $this->actingAs($this->manager)->post(route('phases.approve', $this->project), $payload)->assertSessionHas('error');
    expect($this->project->fresh()->status)->toBe(ProjectStatus::Active);

    closingApproval($this)->assertSessionHas('status');
    $this->actingAs($this->manager)->post(route('phases.approve', $this->project), $payload)->assertForbidden();

    expect(AuditLog::query()->where('action', 'project.phase_advanced')->count())->toBe(1);
});

it('muestra el botón de aprobación en la verificación al gerente y no al Superadmin', function (): void {
    closingReady($this);

    $this->actingAs($this->manager)->get(route('closing.index', $this->project))
        ->assertOk()->assertSee('Registrar aprobación del cierre')->assertSee('dlg-approval', false);

    $this->actingAs(User::factory()->superadmin()->create())->get(route('closing.index', $this->project))
        ->assertOk()->assertDontSee('Registrar aprobación del cierre');
});
