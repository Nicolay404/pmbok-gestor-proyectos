<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\User;
use App\Policies\MonitoringPolicy;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec008Collections();
});

it('permite al gerente asignado leer y gestionar seguimiento en un proyecto activo', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $policy = app(MonitoringPolicy::class);

    expect($policy->view($manager, $project))->toBeTrue()
        ->and($policy->manageEvm($manager, $project))->toBeTrue()
        ->and($policy->manageChanges($manager, $project))->toBeTrue()
        ->and($policy->manageRiskFollowup($manager, $project))->toBeTrue()
        ->and($policy->manageLessons($manager, $project))->toBeTrue();
});

it('niega al Superadmin todas las acciones de escritura pero permite lectura', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $policy = app(MonitoringPolicy::class);

    expect($policy->view($superadmin, $project))->toBeTrue()
        ->and($policy->manageEvm($superadmin, $project))->toBeFalse()
        ->and($policy->manageChanges($superadmin, $project))->toBeFalse()
        ->and($policy->manageRiskFollowup($superadmin, $project))->toBeFalse()
        ->and($policy->manageLessons($superadmin, $project))->toBeFalse();
});

it('niega lectura y escritura a un gerente ajeno al proyecto', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $project = monitoringProject($owner);
    $policy = app(MonitoringPolicy::class);

    expect($policy->view($other, $project))->toBeFalse()
        ->and($policy->manageEvm($other, $project))->toBeFalse()
        ->and($policy->manageChanges($other, $project))->toBeFalse()
        ->and($policy->manageRiskFollowup($other, $project))->toBeFalse()
        ->and($policy->manageLessons($other, $project))->toBeFalse();
});

it('deja en solo lectura los proyectos pausados, cerrados o cancelados', function (ProjectStatus $status): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager, status: $status, phase: Phase::MonitoringControl);
    $policy = app(MonitoringPolicy::class);

    expect($policy->view($manager, $project))->toBeTrue()
        ->and($policy->manageEvm($manager, $project))->toBeFalse()
        ->and($policy->manageChanges($manager, $project))->toBeFalse()
        ->and($policy->manageRiskFollowup($manager, $project))->toBeFalse()
        ->and($policy->manageLessons($manager, $project))->toBeFalse();
})->with([
    'pausado' => [ProjectStatus::Paused],
    'cerrado' => [ProjectStatus::Closed],
    'cancelado' => [ProjectStatus::Cancelled],
]);
