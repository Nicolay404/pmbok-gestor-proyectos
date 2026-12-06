<?php

use App\Contracts\ProjectScoped;
use App\Models\User;
use App\Policies\ProjectScopePolicy;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec002Collections();
});

function fakeScopedProject(string $projectId, ?string $managerId): ProjectScoped
{
    return new class($projectId, $managerId) implements ProjectScoped
    {
        public function __construct(
            private readonly string $projectId,
            private readonly ?string $managerId,
        ) {}

        public function getProjectId(): string
        {
            return $this->projectId;
        }

        public function getProjectManagerId(): ?string
        {
            return $this->managerId;
        }
    };
}

it('permite a un gerente ver y gestionar su proyecto asignado y le niega el proyecto de otro gerente', function (): void {
    $managerA = User::factory()->manager()->create();
    $managerB = User::factory()->manager()->create();

    $projectA = fakeScopedProject('proj-a', (string) $managerA->getKey());
    $projectB = fakeScopedProject('proj-b', (string) $managerB->getKey());
    $unassigned = fakeScopedProject('proj-c', null);

    $policy = new ProjectScopePolicy;

    expect($policy->viewAny($managerA))->toBeTrue()
        ->and($policy->view($managerA, $projectA))->toBeTrue()
        ->and($policy->manage($managerA, $projectA))->toBeTrue()
        ->and($policy->view($managerA, $projectB))->toBeFalse()
        ->and($policy->manage($managerA, $projectB))->toBeFalse()
        ->and($policy->view($managerA, $unassigned))->toBeFalse()
        ->and($policy->manage($managerA, $unassigned))->toBeFalse();
});

it('permite al Superadmin consultar todos los proyectos en modo lectura sin permisos de gestión de gerente', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $managerA = User::factory()->manager()->create();
    $managerB = User::factory()->manager()->create();

    $projectA = fakeScopedProject('proj-a', (string) $managerA->getKey());
    $projectB = fakeScopedProject('proj-b', (string) $managerB->getKey());

    expect(Gate::forUser($superadmin)->allows('viewAny', ProjectScoped::class))->toBeTrue()
        ->and(Gate::forUser($superadmin)->allows('view', $projectA))->toBeTrue()
        ->and(Gate::forUser($superadmin)->allows('view', $projectB))->toBeTrue()
        ->and(Gate::forUser($superadmin)->allows('manage', $projectA))->toBeFalse()
        ->and(Gate::forUser($superadmin)->allows('manage', $projectB))->toBeFalse();
});

it('deniega todo acceso por proyecto a usuarios desactivados de cualquier rol', function (): void {
    $inactiveSuperadmin = User::factory()->superadmin()->inactive()->create();
    $inactiveManager = User::factory()->manager()->inactive()->create();
    $ownProject = fakeScopedProject('proj-own', (string) $inactiveManager->getKey());

    $policy = new ProjectScopePolicy;

    expect($policy->viewAny($inactiveSuperadmin))->toBeFalse()
        ->and($policy->view($inactiveSuperadmin, $ownProject))->toBeFalse()
        ->and($policy->manage($inactiveSuperadmin, $ownProject))->toBeFalse()
        ->and($policy->viewAny($inactiveManager))->toBeFalse()
        ->and($policy->view($inactiveManager, $ownProject))->toBeFalse()
        ->and($policy->manage($inactiveManager, $ownProject))->toBeFalse();
});
