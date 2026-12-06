<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec002Collections();
});

it('crea 1 Superadmin y 3 Administradores activos de forma idempotente y listos para iniciar sesión', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(UserSeeder::class);

    expect(User::query()->count())->toBe(4)
        ->and(User::query()->superadmins()->active()->count())->toBe(1)
        ->and(User::query()->managers()->active()->count())->toBe(3);

    $this->post('/iniciar-sesion', [
        'email' => 'pmo@pmbok.local',
        'password' => 'Pmbok2026!',
    ])->assertRedirect(route('dashboard'));

    $this->post('/cerrar-sesion')->assertRedirect(route('login'));

    $this->post('/iniciar-sesion', [
        'email' => 'gerente1@pmbok.local',
        'password' => 'Pmbok2026!',
    ])->assertRedirect(route('dashboard'));
});
