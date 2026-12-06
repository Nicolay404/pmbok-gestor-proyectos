<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();

    $this->superadmin = User::factory()->superadmin()->create();
    $this->owner = User::factory()->manager()->create();
    $this->otherManager = User::factory()->manager()->create();
    $this->inactiveSuperadmin = User::factory()->superadmin()->inactive()->create();
});

function projectWith(User $manager, ProjectStatus $status = ProjectStatus::Active, Phase $phase = Phase::Planning): Project
{
    return Project::factory()->managedBy($manager)->withStatus($status)->inPhase($phase)->create();
}

it('aplica la matriz de la ProjectPolicy en un proyecto activo', function (): void {
    $project = projectWith($this->owner);

    // Superadmin: lectura y administración, nunca trabajo sobre entregables (FR-005).
    expect($this->superadmin->can('viewAny', Project::class))->toBeTrue()
        ->and($this->superadmin->can('view', $project))->toBeTrue()
        ->and($this->superadmin->can('create', Project::class))->toBeTrue()
        ->and($this->superadmin->can('update', $project))->toBeTrue()
        ->and($this->superadmin->can('changeStatus', $project))->toBeTrue()
        ->and($this->superadmin->can('retreat', $project))->toBeTrue()
        ->and($this->superadmin->can('downloadEvidence', $project))->toBeTrue()
        ->and($this->superadmin->can('work', $project))->toBeFalse();

    // Gerente asignado: trabaja su proyecto, no lo administra.
    expect($this->owner->can('viewAny', Project::class))->toBeTrue()
        ->and($this->owner->can('view', $project))->toBeTrue()
        ->and($this->owner->can('work', $project))->toBeTrue()
        ->and($this->owner->can('downloadEvidence', $project))->toBeTrue()
        ->and($this->owner->can('create', Project::class))->toBeFalse()
        ->and($this->owner->can('update', $project))->toBeFalse()
        ->and($this->owner->can('changeStatus', $project))->toBeFalse()
        ->and($this->owner->can('retreat', $project))->toBeFalse();

    // Otro gerente: nada sobre un proyecto ajeno (SC-002).
    foreach (['view', 'work', 'update', 'changeStatus', 'retreat', 'downloadEvidence'] as $ability) {
        expect($this->otherManager->can($ability, $project))->toBeFalse("El otro gerente no debería poder {$ability}");
    }

    // Usuario inactivo: nada.
    foreach (['view', 'update', 'retreat'] as $ability) {
        expect($this->inactiveSuperadmin->can($ability, $project))->toBeFalse();
    }
    expect($this->inactiveSuperadmin->can('create', Project::class))->toBeFalse();
});

it('bloquea el trabajo del gerente si el proyecto no está activo', function (ProjectStatus $status): void {
    $project = projectWith($this->owner, $status);

    expect($this->owner->can('work', $project))->toBeFalse()
        ->and($this->owner->can('view', $project))->toBeTrue()
        ->and($this->superadmin->can('retreat', $project))->toBeFalse();
})->with([ProjectStatus::Paused, ProjectStatus::Closed, ProjectStatus::Cancelled]);

it('impide editar o cambiar el estado de un proyecto cerrado o cancelado', function (ProjectStatus $status): void {
    $project = projectWith($this->owner, $status);

    expect($this->superadmin->can('update', $project))->toBeFalse()
        ->and($this->superadmin->can('changeStatus', $project))->toBeFalse()
        ->and($this->superadmin->can('view', $project))->toBeTrue();
})->with([ProjectStatus::Closed, ProjectStatus::Cancelled]);

it('permite editar y cambiar el estado de un proyecto en pausa', function (): void {
    $project = projectWith($this->owner, ProjectStatus::Paused);

    expect($this->superadmin->can('update', $project))->toBeTrue()
        ->and($this->superadmin->can('changeStatus', $project))->toBeTrue();
});

it('no permite retroceder desde la fase Inicio', function (): void {
    $project = projectWith($this->owner, ProjectStatus::Active, Phase::Initiation);

    expect($this->superadmin->can('retreat', $project))->toBeFalse();
});
