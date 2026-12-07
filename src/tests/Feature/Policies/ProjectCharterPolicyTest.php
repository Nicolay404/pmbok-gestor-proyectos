<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();

    $this->superadmin = User::factory()->superadmin()->create();
    $this->owner = User::factory()->manager()->create();
    $this->otherManager = User::factory()->manager()->create();
});

function charterProject(User $owner, ProjectStatus $status = ProjectStatus::Active, Phase $phase = Phase::Initiation): Project
{
    return Project::factory()->managedBy($owner)->withStatus($status)->inPhase($phase)->create();
}

/**
 * @return array<string, bool>
 */
function charterAbilities(User $user, Project $project): array
{
    return [
        'view' => $user->can('view', $project),
        'edit' => $user->can('edit', [ProjectCharter::class, $project]),
        'decide' => $user->can('decide', [ProjectCharter::class, $project]),
        'reopen' => $user->can('reopen', [ProjectCharter::class, $project]),
    ];
}

it('deja al gerente asignado editar, decidir y reabrir el acta en Inicio con el proyecto Activo (FR-009, FR-019)', function (): void {
    expect(charterAbilities($this->owner, charterProject($this->owner)))
        ->toBe(['view' => true, 'edit' => true, 'decide' => true, 'reopen' => true]);
});

it('deja el acta en solo lectura fuera de Inicio (FR-015)', function (Phase $phase): void {
    expect(charterAbilities($this->owner, charterProject($this->owner, phase: $phase)))
        ->toBe(['view' => true, 'edit' => false, 'decide' => false, 'reopen' => false]);
})->with([Phase::Planning, Phase::Execution, Phase::Closing]);

it('deja el acta en solo lectura si el proyecto no está Activo', function (ProjectStatus $status): void {
    expect(charterAbilities($this->owner, charterProject($this->owner, $status)))
        ->toBe(['view' => true, 'edit' => false, 'decide' => false, 'reopen' => false]);
})->with([ProjectStatus::Paused, ProjectStatus::Closed, ProjectStatus::Cancelled]);

it('deja al Superadmin solo consultar el acta (FR-019)', function (): void {
    expect(charterAbilities($this->superadmin, charterProject($this->owner)))
        ->toBe(['view' => true, 'edit' => false, 'decide' => false, 'reopen' => false]);
});

it('no deja a un gerente ajeno ver ni modificar el acta (SC-002)', function (): void {
    expect(charterAbilities($this->otherManager, charterProject($this->owner)))
        ->toBe(['view' => false, 'edit' => false, 'decide' => false, 'reopen' => false]);
});
