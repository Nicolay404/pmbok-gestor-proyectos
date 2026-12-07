<?php

use App\Models\RiskCategory;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();

    $this->category = RiskCategory::factory()->create();
});

it('deja al Superadmin activo ver y gestionar el catálogo de categorías (FR-020)', function (): void {
    $superadmin = User::factory()->superadmin()->create();

    expect($superadmin->can('viewAny', RiskCategory::class))->toBeTrue()
        ->and($superadmin->can('create', RiskCategory::class))->toBeTrue()
        ->and($superadmin->can('update', $this->category))->toBeTrue();
});

it('no deja al gerente ver ni gestionar el catálogo', function (): void {
    $manager = User::factory()->manager()->create();

    expect($manager->can('viewAny', RiskCategory::class))->toBeFalse()
        ->and($manager->can('create', RiskCategory::class))->toBeFalse()
        ->and($manager->can('update', $this->category))->toBeFalse();
});

it('no deja al Superadmin desactivado gestionar el catálogo', function (): void {
    $inactive = User::factory()->superadmin()->inactive()->create();

    expect($inactive->can('viewAny', RiskCategory::class))->toBeFalse()
        ->and($inactive->can('update', $this->category))->toBeFalse();
});
