<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\User;
use App\Policies\ClosingPolicy;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
});

it('permite al gerente asignado ver y gestionar el cierre de un proyecto activo en Cierre', function (): void {
    $manager = User::factory()->create();
    $project = closingProject($manager);
    $policy = app(ClosingPolicy::class);

    expect($policy->view($manager, $project))->toBeTrue()
        ->and($policy->manage($manager, $project))->toBeTrue();
});

it('permite al Superadmin ver pero no gestionar', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $project = closingProject(User::factory()->create());
    $policy = app(ClosingPolicy::class);

    expect($policy->view($superadmin, $project))->toBeTrue()
        ->and($policy->manage($superadmin, $project))->toBeFalse();
});

it('niega ver y gestionar a un gerente ajeno', function (): void {
    $project = closingProject(User::factory()->create());
    $other = User::factory()->create();
    $policy = app(ClosingPolicy::class);

    expect($policy->view($other, $project))->toBeFalse()
        ->and($policy->manage($other, $project))->toBeFalse();
});

it('deja un proyecto Cerrado en solo lectura', function (): void {
    $manager = User::factory()->create();
    $project = closingProject($manager, status: ProjectStatus::Closed);
    $policy = app(ClosingPolicy::class);

    expect($policy->view($manager, $project))->toBeTrue()
        ->and($policy->manage($manager, $project))->toBeFalse();
});

it('niega ver y gestionar mientras el proyecto no llegó a Cierre', function (Phase $phase): void {
    $manager = User::factory()->create();
    $project = closingProject($manager, phase: $phase);
    $policy = app(ClosingPolicy::class);

    expect($policy->view($manager, $project))->toBeFalse()
        ->and($policy->manage($manager, $project))->toBeFalse();
})->with([Phase::Initiation, Phase::Planning, Phase::Execution, Phase::MonitoringControl]);

it('niega gestionar un proyecto pausado o cancelado', function (ProjectStatus $status): void {
    $manager = User::factory()->create();
    $project = closingProject($manager, status: $status);

    expect(app(ClosingPolicy::class)->manage($manager, $project))->toBeFalse();
})->with([ProjectStatus::Paused, ProjectStatus::Cancelled]);
