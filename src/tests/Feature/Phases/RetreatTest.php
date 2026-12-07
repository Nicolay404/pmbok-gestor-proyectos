<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use Database\Factories\ProjectFactory;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();

    $this->manager = User::factory()->manager()->create();
    $this->superadmin = User::factory()->superadmin()->create();
    $this->project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Planning)->withDeliverables([
        ProjectFactory::deliverable(Phase::Initiation, true, 'completed', ['name' => 'Acta de constitución']),
        ProjectFactory::deliverable(Phase::Planning, true, 'pending', ['name' => 'Cronograma']),
    ])->create();
});

it('permite al Superadmin retroceder con motivo y devuelve la edición al gerente (historia 2, escenario 8)', function (): void {
    $this->actingAs($this->superadmin)
        ->post(route('phases.retreat', $this->project), ['version' => 1, 'reason' => 'El sponsor pidió revisar el acta'])
        ->assertRedirect(route('projects.phase', [$this->project, 'initiation']));

    $fresh = $this->project->fresh();
    expect($fresh->current_phase)->toBe(Phase::Initiation)
        ->and(collect($fresh->phase_transitions)->last()['type'])->toBe('retreat');

    $log = AuditLog::query()->where('action', 'project.phase_retreated')->first();
    expect($log->after['reason'])->toBe('El sponsor pidió revisar el acta');

    // El gerente vuelve a poder reabrir el entregable de Inicio.
    $charter = collect($fresh->deliverables)->firstWhere('name', 'Acta de constitución');
    $this->actingAs($this->manager)
        ->post(route('deliverables.reopen', [$this->project, $charter['id']]))
        ->assertRedirect();
    expect(collect($this->project->fresh()->deliverables)->firstWhere('name', 'Acta de constitución')['status'])->toBe('pending');
});

it('exige el motivo del retroceso', function (): void {
    $this->actingAs($this->superadmin)
        ->post(route('phases.retreat', $this->project), ['version' => 1, 'reason' => ''])
        ->assertSessionHasErrors('reason');

    expect($this->project->fresh()->current_phase)->toBe(Phase::Planning);
});

it('impide al gerente retroceder de fase (historia 2, escenario 9)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('phases.retreat', $this->project), ['version' => 1, 'reason' => 'Quiero volver'])
        ->assertForbidden();

    expect($this->project->fresh()->current_phase)->toBe(Phase::Planning);
});
