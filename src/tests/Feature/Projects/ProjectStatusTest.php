<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use Database\Factories\ProjectFactory;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();
    seedProjectCatalogs();

    $this->superadmin = User::factory()->superadmin()->create();
    $this->manager = User::factory()->manager()->create();
    $this->project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Planning)->withDeliverables([
        ProjectFactory::deliverable(Phase::Planning, true, 'pending', ['name' => 'Cronograma']),
    ])->create();
});

function changeStatus(object $test, Project $project, string $status, string $reason = 'Motivo del cambio', ?User $actor = null)
{
    return $test->actingAs($actor ?? $test->superadmin)->post(route('projects.status', $project), [
        'status' => $status,
        'reason' => $reason,
        'version' => $project->fresh()->version,
    ]);
}

it('pausa y reactiva un proyecto con motivo y lo audita (FR-019)', function (): void {
    changeStatus($this, $this->project, 'paused', 'Falta presupuesto')
        ->assertRedirect(route('projects.phase', [$this->project, 'planning']));

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Paused)
        ->and($this->project->fresh()->status_reason)->toBe('Falta presupuesto');

    changeStatus($this, $this->project, 'active', 'Presupuesto aprobado')->assertRedirect();
    expect($this->project->fresh()->status)->toBe(ProjectStatus::Active)
        ->and(AuditLog::query()->where('action', 'project.status_changed')->count())->toBe(2);
});

it('exige el motivo', function (): void {
    changeStatus($this, $this->project, 'paused', '')->assertSessionHasErrors('reason');

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Active);
});

it('trata Cancelado y Cerrado como estados finales', function (): void {
    changeStatus($this, $this->project, 'cancelled', 'Se canceló el contrato')->assertRedirect();
    expect($this->project->fresh()->status)->toBe(ProjectStatus::Cancelled);

    changeStatus($this, $this->project, 'active')->assertForbidden();

    $closed = Project::factory()->managedBy($this->manager)->inPhase(Phase::Closing)->withStatus(ProjectStatus::Closed)->create();
    changeStatus($this, $closed, 'paused')->assertForbidden();
});

it('rechaza transiciones no permitidas y el estado Cerrado manual', function (): void {
    changeStatus($this, $this->project, 'active')->assertSessionHas('error');
    changeStatus($this, $this->project, 'closed')->assertSessionHasErrors('status');

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Active);
});

it('impide al gerente cambiar el estado', function (): void {
    changeStatus($this, $this->project, 'paused', 'Quiero pausar', $this->manager)->assertForbidden();
});

it('bloquea el trabajo del gerente mientras el proyecto está En pausa', function (): void {
    changeStatus($this, $this->project, 'paused', 'Falta presupuesto');
    $deliverable = $this->project->fresh()->deliverables[0]['id'];

    $this->actingAs($this->manager)
        ->post(route('deliverables.complete', [$this->project, $deliverable]), ['evidence_type' => 'link', 'evidence_url' => 'https://ejemplo.test/doc'])
        ->assertForbidden();

    $this->actingAs($this->manager)
        ->post(route('phases.approve', $this->project), [
            'version' => $this->project->fresh()->version,
            'decision' => 'rejected',
            'approver_name' => 'Sponsor',
            'approver_role' => 'Sponsor',
            'approved_on' => now()->toDateString(),
            'comment' => 'No',
        ])
        ->assertForbidden();
});

it('ofrece al Superadmin el diálogo de cambio de estado en la carpeta del proyecto', function (): void {
    $this->actingAs($this->superadmin)
        ->get(route('projects.phase', [$this->project, 'planning']))
        ->assertOk()
        ->assertSee('Cambiar estado');

    $this->actingAs($this->manager)
        ->get(route('projects.phase', [$this->project, 'planning']))
        ->assertOk()
        ->assertDontSee('Cambiar estado');
});
