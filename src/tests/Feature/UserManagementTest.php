<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec002Collections();
});

it('permite al Superadmin listar y filtrar usuarios', function (): void {
    $superadmin = User::factory()->superadmin()->create(['name' => 'Ana Morales']);
    User::factory()->manager()->create(['name' => 'Carlos Mendoza', 'email' => 'carlos@pmbok.local']);
    User::factory()->manager()->inactive()->create(['name' => 'Diego Inactivo', 'email' => 'diego@pmbok.local']);

    $this->actingAs($superadmin)
        ->get('/usuarios')
        ->assertOk()
        ->assertSee('Ana Morales')
        ->assertSee('Carlos Mendoza')
        ->assertSee('Diego Inactivo');

    $this->actingAs($superadmin)
        ->get('/usuarios?role=manager&status=active&search=Carlos')
        ->assertOk()
        ->assertSee('Carlos Mendoza')
        ->assertDontSee('Diego Inactivo');
});

it('permite al Superadmin crear un nuevo Administrador con validaciones', function (): void {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)
        ->get('/usuarios/crear')
        ->assertOk()
        ->assertSee('Crear usuario');

    $this->actingAs($superadmin)
        ->post('/usuarios', [
            'name' => 'Nuevo Gerente',
            'email' => 'nuevo@pmbok.local',
            'password' => 'Pmbok2026!',
            'password_confirmation' => 'Pmbok2026!',
            'role' => UserRole::Manager->value,
        ])
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('status');

    $created = User::query()->where('email', 'nuevo@pmbok.local')->first();
    expect($created)->not->toBeNull()
        ->and($created->isManager())->toBeTrue()
        ->and($created->isActive())->toBeTrue();

    // Correo duplicado debe rechazarse (sin distinguir mayúsculas)
    $this->actingAs($superadmin)
        ->from('/usuarios/crear')
        ->post('/usuarios', [
            'name' => 'Duplicado',
            'email' => 'NUEVO@PMBOK.LOCAL',
            'password' => 'Pmbok2026!',
            'password_confirmation' => 'Pmbok2026!',
            'role' => UserRole::Manager->value,
        ])
        ->assertRedirect('/usuarios/crear')
        ->assertSessionHasErrors('email');
});

it('permite al Superadmin editar datos y cambiar el rol de un usuario con auditoría', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create([
        'name' => 'Lucía Herrera',
        'email' => 'lucia@pmbok.local',
    ]);

    $this->actingAs($superadmin)
        ->get('/usuarios/'.$manager->getKey().'/editar')
        ->assertOk()
        ->assertSee('Lucía Herrera');

    $this->actingAs($superadmin)
        ->put('/usuarios/'.$manager->getKey(), [
            'name' => 'Lucía Herrera PMO',
            'email' => 'lucia@pmbok.local',
            'role' => UserRole::Superadmin->value,
        ])
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('status');

    expect($manager->fresh()->isSuperadmin())->toBeTrue()
        ->and($manager->fresh()->name)->toBe('Lucía Herrera PMO')
        ->and(AuditLog::query()->where('action', 'user.role_changed')->exists())->toBeTrue();
});

it('impide por HTTP degradar el rol del único Superadmin activo mostrando un error claro', function (): void {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)
        ->from('/usuarios/'.$superadmin->getKey().'/editar')
        ->put('/usuarios/'.$superadmin->getKey(), [
            'name' => $superadmin->name,
            'email' => $superadmin->email,
            'role' => UserRole::Manager->value,
        ])
        ->assertRedirect('/usuarios/'.$superadmin->getKey().'/editar')
        ->assertSessionHasErrors('role');

    expect($superadmin->fresh()->isSuperadmin())->toBeTrue();
});

it('permite al Superadmin desactivar y reactivar a un usuario pero impide autodesactivarse', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create();

    $this->actingAs($superadmin)
        ->patch('/usuarios/'.$superadmin->getKey().'/desactivar')
        ->assertForbidden();

    $this->actingAs($superadmin)
        ->patch('/usuarios/'.$manager->getKey().'/desactivar')
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('status');

    expect($manager->fresh()->isActive())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'user.deactivated')->exists())->toBeTrue();

    $this->actingAs($superadmin)
        ->patch('/usuarios/'.$manager->getKey().'/reactivar')
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('status');

    expect($manager->fresh()->isActive())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'user.reactivated')->exists())->toBeTrue();
});

it('devuelve HTTP 403 en español cuando un Administrador intenta gestionar usuarios', function (): void {
    $manager = User::factory()->manager()->create();
    $other = User::factory()->manager()->create();

    $this->actingAs($manager)
        ->get('/usuarios')
        ->assertForbidden()
        ->assertSee('Acceso denegado');

    $this->actingAs($manager)
        ->get('/usuarios/crear')
        ->assertForbidden();

    $this->actingAs($manager)
        ->post('/usuarios', [
            'name' => 'Intento',
            'email' => 'intento@pmbok.local',
            'password' => 'Pmbok2026!',
            'password_confirmation' => 'Pmbok2026!',
            'role' => UserRole::Manager->value,
        ])
        ->assertForbidden();

    $this->actingAs($manager)
        ->put('/usuarios/'.$other->getKey(), [
            'name' => 'Modificado',
            'email' => $other->email,
            'role' => UserRole::Superadmin->value,
        ])
        ->assertForbidden();

    $this->actingAs($manager)
        ->patch('/usuarios/'.$other->getKey().'/desactivar')
        ->assertForbidden();

    expect(User::query()->where('email', 'intento@pmbok.local')->exists())->toBeFalse()
        ->and($other->fresh()->isActive())->toBeTrue();
});
