<?php

use App\Models\Project;
use App\Models\User;
use App\Policies\ProjectPolicy;
use App\Policies\ProjectScopePolicy;
use App\Policies\ScorecardPolicy;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
});

it('permite al Superadmin ver el CMI del portafolio y cualquier CMI de proyecto', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create();
    $project = Project::factory()->managedBy($manager)->create();

    $policy = new ScorecardPolicy(new ProjectPolicy(new ProjectScopePolicy));

    expect($policy->viewIndex($superadmin))->toBeTrue()
        ->and($policy->viewPortfolio($superadmin))->toBeTrue()
        ->and($policy->viewProject($superadmin, $project))->toBeTrue();
});

it('permite al Administrador ver solo su índice y el CMI de su proyecto asignado, negando portafolio y ajenos', function (): void {
    $managerA = User::factory()->manager()->create();
    $managerB = User::factory()->manager()->create();
    $ownProject = Project::factory()->managedBy($managerA)->create();
    $foreignProject = Project::factory()->managedBy($managerB)->create();

    $policy = new ScorecardPolicy(new ProjectPolicy(new ProjectScopePolicy));

    expect($policy->viewIndex($managerA))->toBeTrue()
        ->and($policy->viewPortfolio($managerA))->toBeFalse()
        ->and($policy->viewProject($managerA, $ownProject))->toBeTrue()
        ->and($policy->viewProject($managerA, $foreignProject))->toBeFalse();
});

it('deniega todo acceso a los CMI a usuarios inactivos de cualquier rol', function (): void {
    $inactiveSuperadmin = User::factory()->superadmin()->inactive()->create();
    $inactiveManager = User::factory()->manager()->inactive()->create();
    $project = Project::factory()->managedBy($inactiveManager)->create();

    $policy = new ScorecardPolicy(new ProjectPolicy(new ProjectScopePolicy));

    expect($policy->viewIndex($inactiveSuperadmin))->toBeFalse()
        ->and($policy->viewPortfolio($inactiveSuperadmin))->toBeFalse()
        ->and($policy->viewProject($inactiveSuperadmin, $project))->toBeFalse()
        ->and($policy->viewIndex($inactiveManager))->toBeFalse()
        ->and($policy->viewPortfolio($inactiveManager))->toBeFalse()
        ->and($policy->viewProject($inactiveManager, $project))->toBeFalse();
});
