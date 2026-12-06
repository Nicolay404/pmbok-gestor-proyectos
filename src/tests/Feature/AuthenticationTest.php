<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec002Collections();
});

it('redirige a iniciar sesión cuando un invitado entra a una ruta protegida', function (): void {
    $this->get('/inicio')->assertRedirect(route('login'));
    $this->get('/')->assertRedirect(route('login'));
    $this->get('/iniciar-sesion')->assertOk()->assertSee('Iniciar sesión');
});

it('permite iniciar sesión a un Superadmin activo y muestra su rol y opciones', function (): void {
    $superadmin = User::factory()->superadmin()->create([
        'name' => 'Ana Morales',
        'email' => 'pmo@pmbok.local',
        'password' => 'Pmbok2026!',
    ]);

    $this->post('/iniciar-sesion', [
        'email' => 'PMO@PMBOK.LOCAL',
        'password' => 'Pmbok2026!',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($superadmin);

    $this->get('/inicio')
        ->assertOk()
        ->assertSee('Ana Morales')
        ->assertSee('Superadmin')
        ->assertSee('Usuarios')
        ->assertSee('Auditoría');
});

it('oculta enlaces exclusivos de PMO en el menú de un Administrador', function (): void {
    $manager = User::factory()->manager()->create([
        'name' => 'Carlos Mendoza',
        'email' => 'gerente1@pmbok.local',
        'password' => 'Pmbok2026!',
    ]);

    $this->actingAs($manager)
        ->get('/inicio')
        ->assertOk()
        ->assertSee('Carlos Mendoza')
        ->assertSee('Administrador')
        ->assertDontSee('/usuarios')
        ->assertDontSee('/auditoria');
});

it('rechaza credenciales incorrectas y registra el evento en auditoría', function (): void {
    User::factory()->manager()->create([
        'email' => 'gerente1@pmbok.local',
        'password' => 'Pmbok2026!',
    ]);

    $this->from('/iniciar-sesion')
        ->post('/iniciar-sesion', [
            'email' => 'gerente1@pmbok.local',
            'password' => 'Incorrecta!',
        ])
        ->assertRedirect('/iniciar-sesion')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(AuditLog::query()->where('action', 'auth.login_failed')->exists())->toBeTrue();
});

it('impide iniciar sesión a un usuario desactivado', function (): void {
    User::factory()->manager()->inactive()->create([
        'email' => 'baja@pmbok.local',
        'password' => 'Pmbok2026!',
    ]);

    $this->from('/iniciar-sesion')
        ->post('/iniciar-sesion', [
            'email' => 'baja@pmbok.local',
            'password' => 'Pmbok2026!',
        ])
        ->assertRedirect('/iniciar-sesion')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('cierra de inmediato la sesión si un usuario es desactivado mientras navega', function (): void {
    $manager = User::factory()->manager()->create(['active' => true]);

    $this->actingAs($manager)->get('/inicio')->assertOk();

    $manager->active = false;
    $manager->save();

    $this->actingAs($manager->fresh())
        ->get('/inicio')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('permite cerrar sesión e invalida el acceso posterior', function (): void {
    $manager = User::factory()->manager()->create();

    $this->actingAs($manager)
        ->post('/cerrar-sesion')
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect(AuditLog::query()->where('action', 'auth.logout')->exists())->toBeTrue();
});

it('limita intentos fallidos consecutivos de inicio de sesión', function (): void {
    User::factory()->manager()->create([
        'email' => 'bruteforce@pmbok.local',
        'password' => 'Pmbok2026!',
    ]);

    $throttleKey = 'bruteforce@pmbok.local|127.0.0.1';
    RateLimiter::clear($throttleKey);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/iniciar-sesion', [
            'email' => 'bruteforce@pmbok.local',
            'password' => 'MalaClave!',
        ])->assertSessionHasErrors('email');
    }

    $response = $this->from('/iniciar-sesion')->post('/iniciar-sesion', [
        'email' => 'bruteforce@pmbok.local',
        'password' => 'Pmbok2026!',
    ]);

    $response->assertRedirect('/iniciar-sesion')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    RateLimiter::clear($throttleKey);
});
