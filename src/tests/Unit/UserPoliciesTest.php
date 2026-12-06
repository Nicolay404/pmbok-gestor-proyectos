<?php

use App\Models\User;
use App\Policies\UserPolicy;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec002Collections();
});

it('permite al Superadmin activo listar, ver, crear, editar y reactivar usuarios', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create();
    $policy = new UserPolicy;

    expect($policy->viewAny($superadmin))->toBeTrue()
        ->and($policy->view($superadmin, $manager))->toBeTrue()
        ->and($policy->create($superadmin))->toBeTrue()
        ->and($policy->update($superadmin, $manager))->toBeTrue()
        ->and($policy->deactivate($superadmin, $manager))->toBeTrue()
        ->and($policy->reactivate($superadmin, $manager))->toBeTrue()
        ->and($policy->delete($superadmin, $manager))->toBeFalse();
});

it('impide que un Superadmin se desactive a sí mismo', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $policy = new UserPolicy;

    expect($policy->deactivate($superadmin, $superadmin))->toBeFalse();
});

it('deniega toda gestión de usuarios a un Administrador', function (): void {
    $manager = User::factory()->manager()->create();
    $other = User::factory()->manager()->create();
    $policy = new UserPolicy;

    expect($policy->viewAny($manager))->toBeFalse()
        ->and($policy->view($manager, $other))->toBeFalse()
        ->and($policy->create($manager))->toBeFalse()
        ->and($policy->update($manager, $other))->toBeFalse()
        ->and($policy->deactivate($manager, $other))->toBeFalse()
        ->and($policy->reactivate($manager, $other))->toBeFalse()
        ->and($policy->delete($manager, $other))->toBeFalse();
});

it('deniega toda gestión de usuarios a un Superadmin inactivo', function (): void {
    $inactiveSuperadmin = User::factory()->superadmin()->inactive()->create();
    $manager = User::factory()->manager()->create();
    $policy = new UserPolicy;

    expect($policy->viewAny($inactiveSuperadmin))->toBeFalse()
        ->and($policy->view($inactiveSuperadmin, $manager))->toBeFalse()
        ->and($policy->create($inactiveSuperadmin))->toBeFalse()
        ->and($policy->update($inactiveSuperadmin, $manager))->toBeFalse()
        ->and($policy->deactivate($inactiveSuperadmin, $manager))->toBeFalse()
        ->and($policy->reactivate($inactiveSuperadmin, $manager))->toBeFalse();
});
