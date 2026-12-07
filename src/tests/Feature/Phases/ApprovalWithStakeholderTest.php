<?php

use App\Enums\Phase;
use App\Models\Project;
use App\Models\User;
use Database\Factories\ProjectFactory;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Planning)->withDeliverables([
        ProjectFactory::deliverable(Phase::Planning, true, 'completed', ['name' => 'Cronograma']),
    ])->create();
    $this->approver = createStakeholderFor($this->project, ['name' => 'María Torres', 'role' => 'Sponsor']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function stepApproval(array $overrides = []): array
{
    return array_merge([
        'version' => 1,
        'decision' => 'approved',
        'approved_on' => now()->toDateString(),
        'comment' => 'Aprobado en el comité.',
    ], $overrides);
}

it('exige elegir a un interesado como persona que aprueba (FR-017)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('phases.approve', $this->project), stepApproval())
        ->assertSessionHasErrors('stakeholder_id');

    expect($this->project->fresh()->current_phase)->toBe(Phase::Planning);
});

it('rechaza a un interesado inactivo o de otro proyecto (FR-017)', function (): void {
    $inactive = createStakeholderFor($this->project, ['status' => 'inactive', 'deactivated_on' => now()->startOfDay(), 'deactivation_reason' => 'Salió']);
    $foreign = createStakeholderFor(initiationProject($this->manager));

    foreach ([$inactive, $foreign] as $candidate) {
        $this->actingAs($this->manager)
            ->post(route('phases.approve', $this->project), stepApproval(['stakeholder_id' => (string) $candidate->getKey()]))
            ->assertSessionHasErrors('stakeholder_id');
    }

    expect($this->project->fresh()->current_phase)->toBe(Phase::Planning);
});

it('guarda la referencia y la copia del interesado, que se conserva al editarlo, y lo marca como usado (FR-017, R10)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('phases.approve', $this->project), stepApproval(['stakeholder_id' => (string) $this->approver->getKey()]))
        ->assertRedirect(route('projects.phase', [$this->project, 'execution']));

    $transition = $this->project->fresh()->phase_transitions[0];
    expect($transition['approver'])->toBe([
        'stakeholder_id' => (string) $this->approver->getKey(),
        'name' => 'María Torres',
        'role' => 'Sponsor',
    ])->and($this->approver->fresh()->used)->toBeTrue();

    $this->approver->update(['name' => 'María Torres Vega', 'role' => 'Directora']);

    expect($this->project->fresh()->phase_transitions[0]['approver']['name'])->toBe('María Torres');
    $this->actingAs($this->manager)
        ->get(route('projects.phase', [$this->project, 'planning']))
        ->assertSee('María Torres')
        ->assertSee('Sponsor');
});

it('muestra con nombre y rol los registros anteriores sin interesado (FR-018)', function (): void {
    $project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Planning)->create([
        'phase_transitions' => [[
            'id' => 'legado-1',
            'type' => 'advance',
            'from_phase' => 'initiation',
            'to_phase' => 'planning',
            'approver' => ['name' => 'Pedro Legado', 'role' => 'Patrocinador'],
            'approved_on' => now()->subMonth()->startOfDay(),
            'comment' => 'Registro de la spec 003',
            'attachment' => null,
            'recorded_by' => (string) $this->manager->getKey(),
            'recorded_at' => now()->subMonth(),
        ]],
    ]);

    $this->actingAs($this->manager)
        ->get(route('projects.phase', [$project, 'initiation']))
        ->assertOk()
        ->assertSee('Pedro Legado')
        ->assertSee('Patrocinador');
});

it('ofrece en el diálogo solo a los interesados activos y explica cuando no hay ninguno', function (): void {
    createStakeholderFor($this->project, ['name' => 'Retirado', 'status' => 'inactive', 'deactivated_on' => now()->startOfDay(), 'deactivation_reason' => 'Salió']);

    $this->actingAs($this->manager)
        ->get(route('projects.phase', [$this->project, 'planning']))
        ->assertSee('María Torres (Sponsor)')
        ->assertDontSee('Retirado');

    $empty = Project::factory()->managedBy($this->manager)->inPhase(Phase::Planning)->create();
    $this->actingAs($this->manager)
        ->get(route('projects.phase', [$empty, 'planning']))
        ->assertSee('No hay interesados activos')
        ->assertSee(route('stakeholders.index', $empty), false);
});
