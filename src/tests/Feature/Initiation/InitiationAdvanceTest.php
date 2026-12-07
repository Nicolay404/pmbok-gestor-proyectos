<?php

use App\Enums\Phase;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = initiationProject($this->manager);
});

it('no avanza desde Inicio sin el acta aprobada y lista lo que falta (FR-012, FR-016)', function (): void {
    $this->actingAs($this->manager)->post(route('stakeholders.store', $this->project), [
        'name' => 'María Torres', 'role' => 'Sponsor', 'power' => 5, 'interest' => 5, 'engagement_strategy' => 'Comité quincenal.',
    ]);
    $stakeholderId = (string) Stakeholder::query()->firstOrFail()->getKey();

    $this->actingAs($this->manager)
        ->from(route('projects.phase', [$this->project, 'initiation']))
        ->post(route('phases.approve', $this->project), [
            'version' => $this->project->fresh()->version,
            'decision' => 'approved',
            'stakeholder_id' => $stakeholderId,
            'approved_on' => now()->toDateString(),
            'comment' => 'Intento de avanzar',
        ])
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Acta de constitución')
            && str_contains($message, 'Aprobación del sponsor')
            && ! str_contains($message, 'Registro de interesados'));

    expect($this->project->fresh()->current_phase)->toBe(Phase::Initiation);
});

it('no permite registrar la aprobación sin interesados activos (FR-017)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('phases.approve', $this->project), [
            'version' => 1,
            'decision' => 'approved',
            'stakeholder_id' => '64b7f0c2a1b2c3d4e5f60718',
            'approved_on' => now()->toDateString(),
            'comment' => 'Sin interesados',
        ])
        ->assertSessionHasErrors('stakeholder_id');

    expect($this->project->fresh()->current_phase)->toBe(Phase::Initiation);
});

it('pasa a Planificación tras registrar interesados, aprobar el acta y aprobar el paso (SC-001)', function (): void {
    $this->actingAs($this->manager)->post(route('stakeholders.store', $this->project), [
        'name' => 'María Torres', 'role' => 'Sponsor', 'power' => 5, 'interest' => 5, 'engagement_strategy' => 'Comité quincenal.',
    ]);
    $sponsorId = (string) Stakeholder::query()->firstOrFail()->getKey();

    $this->actingAs($this->manager)->put(route('charter.update', $this->project), [
        'version' => 0,
        'objective' => 'Objetivo',
        'business_justification' => 'Justificación',
        'high_level_scope' => 'Alcance',
        'preliminary_budget' => '15000',
        'preliminary_start' => '2027-01-04',
        'preliminary_end' => '2027-06-30',
        'sponsor_id' => $sponsorId,
        'assumptions' => 'Supuesto',
        'constraints' => 'Restricción',
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->manager)->post(route('charter.decide', $this->project), [
        'version' => ProjectCharter::query()->firstOrFail()->version,
        'decision' => 'approved',
        'decided_on' => now()->toDateString(),
        'comment' => 'Aprobada',
    ])->assertSessionHasNoErrors();

    expect(initiationStatuses($this->project))->each->toBe('completed');

    $this->actingAs($this->manager)
        ->post(route('phases.approve', $this->project), [
            'version' => $this->project->fresh()->version,
            'decision' => 'approved',
            'stakeholder_id' => $sponsorId,
            'approved_on' => now()->toDateString(),
            'comment' => 'Pasa a planificación',
        ])
        ->assertRedirect(route('projects.phase', [$this->project, 'planning']));

    expect($this->project->fresh()->current_phase)->toBe(Phase::Planning);
});
