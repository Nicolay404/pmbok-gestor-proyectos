<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();

    $this->superadmin = User::factory()->superadmin()->create();
    $this->owner = User::factory()->manager()->create();
    $this->otherManager = User::factory()->manager()->create();
});

/**
 * @return array{0: Project, 1: Stakeholder}
 */
function stakeholderScenario(User $owner, ProjectStatus $status = ProjectStatus::Active, Phase $phase = Phase::Initiation): array
{
    $project = Project::factory()->managedBy($owner)->withStatus($status)->inPhase($phase)->create();

    return [$project, createStakeholderFor($project)];
}

it('deja al gerente asignado gestionar los interesados de su proyecto activo en cualquier fase (FR-004, FR-019)', function (Phase $phase): void {
    [$project, $stakeholder] = stakeholderScenario($this->owner, phase: $phase);

    expect($this->owner->can('view', $project))->toBeTrue()
        ->and($this->owner->can('create', [Stakeholder::class, $project]))->toBeTrue()
        ->and($this->owner->can('update', $stakeholder))->toBeTrue()
        ->and($this->owner->can('deactivate', $stakeholder))->toBeTrue()
        ->and($this->owner->can('delete', $stakeholder))->toBeTrue();
})->with([Phase::Initiation, Phase::Planning, Phase::Closing]);

it('deja al Superadmin solo consultar los interesados (FR-019)', function (): void {
    [$project, $stakeholder] = stakeholderScenario($this->owner);

    expect($this->superadmin->can('view', $project))->toBeTrue()
        ->and($this->superadmin->can('create', [Stakeholder::class, $project]))->toBeFalse()
        ->and($this->superadmin->can('update', $stakeholder))->toBeFalse()
        ->and($this->superadmin->can('deactivate', $stakeholder))->toBeFalse()
        ->and($this->superadmin->can('delete', $stakeholder))->toBeFalse();
});

it('no deja a un gerente ajeno ver ni gestionar los interesados (SC-002)', function (): void {
    [$project, $stakeholder] = stakeholderScenario($this->owner);

    expect($this->otherManager->can('view', $project))->toBeFalse()
        ->and($this->otherManager->can('create', [Stakeholder::class, $project]))->toBeFalse()
        ->and($this->otherManager->can('update', $stakeholder))->toBeFalse()
        ->and($this->otherManager->can('deactivate', $stakeholder))->toBeFalse()
        ->and($this->otherManager->can('delete', $stakeholder))->toBeFalse();
});

it('deja el registro en solo lectura si el proyecto no está Activo (FR-004)', function (ProjectStatus $status): void {
    [$project, $stakeholder] = stakeholderScenario($this->owner, $status);

    expect($this->owner->can('view', $project))->toBeTrue()
        ->and($this->owner->can('create', [Stakeholder::class, $project]))->toBeFalse()
        ->and($this->owner->can('update', $stakeholder))->toBeFalse()
        ->and($this->owner->can('deactivate', $stakeholder))->toBeFalse()
        ->and($this->owner->can('delete', $stakeholder))->toBeFalse();
})->with([ProjectStatus::Paused, ProjectStatus::Closed, ProjectStatus::Cancelled]);

it('no deja escribir a un gerente asignado que fue desactivado', function (): void {
    [$project, $stakeholder] = stakeholderScenario($this->owner);
    $this->owner->update(['active' => false]);

    expect($this->owner->can('view', $project))->toBeFalse()
        ->and($this->owner->can('create', [Stakeholder::class, $project]))->toBeFalse()
        ->and($this->owner->can('update', $stakeholder))->toBeFalse();
});
