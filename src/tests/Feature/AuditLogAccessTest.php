<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec002Collections();
});

it('permite al Superadmin consultar la bitácora ordenada y filtrarla por actor, acción, entidad y fechas', function (): void {
    $superadmin = User::factory()->superadmin()->create(['name' => 'Ana PMO']);
    $manager = User::factory()->manager()->create(['name' => 'Carlos Mendoza']);

    $logger = new AuditLogger;
    $logger->record('user.created', 'user', (string) $manager->getKey(), null, ['name' => 'Carlos Mendoza'], $superadmin);
    $logger->record('auth.login_succeeded', 'user', (string) $manager->getKey(), null, ['role' => 'manager'], $manager);
    $logger->record('project.created', 'project', 'proj-42', null, ['name' => 'Proyecto Alfa'], $superadmin);

    $this->actingAs($superadmin)
        ->get('/auditoria')
        ->assertOk()
        ->assertSee('user.created')
        ->assertSee('auth.login_succeeded')
        ->assertSee('project.created');

    $this->actingAs($superadmin)
        ->get('/auditoria?actor_id='.$manager->getKey().'&action=auth.login_succeeded')
        ->assertOk()
        ->assertViewHas('entries', fn ($entries): bool => $entries->total() === 1 && $entries->first()->action === 'auth.login_succeeded')
        ->assertDontSee('proj-42');

    $this->actingAs($superadmin)
        ->get('/auditoria?subject_type=project')
        ->assertOk()
        ->assertViewHas('entries', fn ($entries): bool => $entries->total() === 1 && $entries->first()->subject_id === 'proj-42')
        ->assertSee('proj-42');

    $today = now()->utc()->toDateString();
    $this->actingAs($superadmin)
        ->get('/auditoria?date_from='.$today.'&date_to='.$today)
        ->assertOk()
        ->assertViewHas('entries', fn ($entries): bool => $entries->total() === 3);
});

it('permite al Superadmin ver el detalle de valores anterior y nuevo de una entrada', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $logger = new AuditLogger;
    $logger->record(
        action: 'user.role_changed',
        subjectType: 'user',
        subjectId: 'u-99',
        before: ['role' => 'manager'],
        after: ['role' => 'superadmin'],
        actor: $superadmin,
    );

    $entry = AuditLog::query()->firstOrFail();

    $this->actingAs($superadmin)
        ->get('/auditoria/'.$entry->getKey())
        ->assertOk()
        ->assertSee('user.role_changed')
        ->assertSee('manager')
        ->assertSee('superadmin');
});

it('rechaza un rango de fechas inválido en los filtros de auditoría', function (): void {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)
        ->from('/auditoria')
        ->get('/auditoria?date_from=2026-12-10&date_to=2026-12-01')
        ->assertRedirect('/auditoria')
        ->assertSessionHasErrors('date_to');
});

it('deniega con HTTP 403 en español el acceso a la bitácora a un Administrador', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create();

    (new AuditLogger)->record('user.created', 'user', (string) $manager->getKey(), null, ['name' => $manager->name], $superadmin);
    $entry = AuditLog::query()->firstOrFail();

    $this->actingAs($manager)
        ->get('/auditoria')
        ->assertForbidden()
        ->assertSee('Acceso denegado');

    $this->actingAs($manager)
        ->get('/auditoria/'.$entry->getKey())
        ->assertForbidden()
        ->assertSee('Acceso denegado');
});
