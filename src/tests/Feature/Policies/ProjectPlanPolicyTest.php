<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();

    $this->superadmin = User::factory()->superadmin()->create();
    $this->owner = User::factory()->manager()->create();
    $this->otherManager = User::factory()->manager()->create();
});

function planAbilities(User $user, Project $project): array
{
    return [
        'view' => $user->can('view', $project),
        'editBaselines' => $user->can('editBaselines', [ProjectPlan::class, $project]),
        'manageRegisters' => $user->can('manageRegisters', [ProjectPlan::class, $project]),
    ];
}

function policyProject(User $owner, ProjectStatus $status = ProjectStatus::Active, Phase $phase = Phase::Planning): Project
{
    return Project::factory()->managedBy($owner)->withStatus($status)->inPhase($phase)->create();
}

it('deja al gerente asignado editar las líneas base y los registros en Planificación con el proyecto Activo', function (): void {
    expect(planAbilities($this->owner, policyProject($this->owner)))
        ->toBe(['view' => true, 'editBaselines' => true, 'manageRegisters' => true]);
});

it('limita las líneas base a la fase de Planificación pero deja los registros en cualquier fase (FR-023)', function (Phase $phase): void {
    expect(planAbilities($this->owner, policyProject($this->owner, phase: $phase)))
        ->toBe(['view' => true, 'editBaselines' => false, 'manageRegisters' => true]);
})->with([Phase::Initiation, Phase::Execution, Phase::MonitoringControl, Phase::Closing]);

it('deja todo en solo lectura si el proyecto no está Activo', function (ProjectStatus $status): void {
    expect(planAbilities($this->owner, policyProject($this->owner, $status)))
        ->toBe(['view' => true, 'editBaselines' => false, 'manageRegisters' => false]);
})->with([ProjectStatus::Paused, ProjectStatus::Closed, ProjectStatus::Cancelled]);

it('deja al Superadmin solo consultar (FR-025)', function (): void {
    expect(planAbilities($this->superadmin, policyProject($this->owner)))
        ->toBe(['view' => true, 'editBaselines' => false, 'manageRegisters' => false]);
});

it('no deja a un gerente ajeno ver ni modificar nada (SC-005)', function (): void {
    expect(planAbilities($this->otherManager, policyProject($this->owner)))
        ->toBe(['view' => false, 'editBaselines' => false, 'manageRegisters' => false]);
});

it('no deja escribir a un gerente asignado que fue desactivado', function (): void {
    $project = policyProject($this->owner);
    $this->owner->update(['active' => false]);

    expect(planAbilities($this->owner, $project))
        ->toBe(['view' => false, 'editBaselines' => false, 'manageRegisters' => false]);
});
