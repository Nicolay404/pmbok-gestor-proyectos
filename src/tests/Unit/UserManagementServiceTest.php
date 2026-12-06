<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\UserManagementService;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec002Collections();
});

it('crea un usuario activo con correo normalizado y registra user.created sin contraseña', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $service = new UserManagementService(new AuditLogger);

    $created = $service->create([
        'name' => 'Lucía Herrera',
        'email' => '  LUCIA@PMBOK.LOCAL ',
        'password' => 'ClaveInicial2026!',
        'role' => UserRole::Manager->value,
    ], $superadmin);

    expect($created->email)->toBe('lucia@pmbok.local')
        ->and($created->isManager())->toBeTrue()
        ->and($created->isActive())->toBeTrue()
        ->and(Hash::check('ClaveInicial2026!', $created->password))->toBeTrue();

    $log = AuditLog::query()->where('action', 'user.created')->first();

    expect($log)->not->toBeNull()
        ->and($log->actor_id)->toBe((string) $superadmin->getKey())
        ->and($log->subject_id)->toBe((string) $created->getKey())
        ->and($log->before)->toBeNull()
        ->and($log->after)->toMatchArray([
            'name' => 'Lucía Herrera',
            'email' => 'lucia@pmbok.local',
            'role' => 'manager',
            'active' => true,
        ])
        ->and($log->after)->not->toHaveKey('password');
});

it('actualiza datos y registra user.role_changed y user.updated según corresponda', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $target = User::factory()->manager()->create([
        'name' => 'Nombre Original',
        'email' => 'original@pmbok.local',
    ]);
    $service = new UserManagementService(new AuditLogger);

    $service->update($target, [
        'name' => 'Nombre Editado',
        'email' => 'editado@pmbok.local',
        'role' => UserRole::Superadmin->value,
    ], $superadmin);

    $fresh = $target->fresh();
    expect($fresh->name)->toBe('Nombre Editado')
        ->and($fresh->email)->toBe('editado@pmbok.local')
        ->and($fresh->isSuperadmin())->toBeTrue();

    $roleLog = AuditLog::query()->where('action', 'user.role_changed')->first();
    $updateLog = AuditLog::query()->where('action', 'user.updated')->first();

    expect($roleLog)->not->toBeNull()
        ->and($roleLog->before)->toBe(['role' => 'manager'])
        ->and($roleLog->after)->toBe(['role' => 'superadmin'])
        ->and($updateLog)->not->toBeNull()
        ->and($updateLog->before)->toMatchArray(['name' => 'Nombre Original'])
        ->and($updateLog->after)->toMatchArray(['name' => 'Nombre Editado']);
});

it('no genera registros de auditoría cuando la edición no cambia ningún campo', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $target = User::factory()->manager()->create([
        'name' => 'Igual',
        'email' => 'igual@pmbok.local',
    ]);
    $service = new UserManagementService(new AuditLogger);

    $service->update($target, [
        'name' => 'Igual',
        'email' => 'igual@pmbok.local',
        'role' => UserRole::Manager->value,
    ], $superadmin);

    expect(AuditLog::query()->count())->toBe(0);
});

it('impide degradar el rol del único Superadmin activo', function (): void {
    $onlySuperadmin = User::factory()->superadmin()->create();
    $service = new UserManagementService(new AuditLogger);

    expect(fn () => $service->update($onlySuperadmin, [
        'name' => $onlySuperadmin->name,
        'email' => $onlySuperadmin->email,
        'role' => UserRole::Manager->value,
    ], $onlySuperadmin))->toThrow(DomainException::class);

    expect($onlySuperadmin->fresh()->isSuperadmin())->toBeTrue();
});

it('desactiva y reactiva a otro usuario registrando auditoría e impide autodesactivación', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create();
    $service = new UserManagementService(new AuditLogger);

    expect(fn () => $service->deactivate($superadmin, $superadmin))
        ->toThrow(DomainException::class);

    $service->deactivate($manager, $superadmin);
    expect($manager->fresh()->isActive())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'user.deactivated')->exists())->toBeTrue();

    $service->reactivate($manager->fresh(), $superadmin);
    expect($manager->fresh()->isActive())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'user.reactivated')->exists())->toBeTrue();
});

it('filtra usuarios por búsqueda, rol y estado', function (): void {
    User::factory()->superadmin()->create(['name' => 'Ana PMO', 'email' => 'pmo@pmbok.local']);
    User::factory()->manager()->create(['name' => 'Carlos Gerente', 'email' => 'carlos@pmbok.local']);
    User::factory()->manager()->inactive()->create(['name' => 'Diego Baja', 'email' => 'diego@pmbok.local']);

    $service = new UserManagementService(new AuditLogger);

    expect($service->list(['role' => 'manager'])->total())->toBe(2)
        ->and($service->list(['role' => 'manager', 'status' => 'active'])->total())->toBe(1)
        ->and($service->list(['status' => 'inactive'])->total())->toBe(1)
        ->and($service->list(['search' => 'Carlos'])->total())->toBe(1);
});
