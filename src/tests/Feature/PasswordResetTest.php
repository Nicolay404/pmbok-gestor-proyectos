<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec002Collections();
    Notification::fake();
});

it('muestra la pantalla de solicitud de recuperación y responde de forma neutra exista o no el correo', function (): void {
    $user = User::factory()->manager()->create(['email' => 'gerente1@pmbok.local']);

    $this->get('/recuperar-contrasena')
        ->assertOk()
        ->assertSee('Recuperar contraseña');

    $existingResponse = $this->post('/recuperar-contrasena', [
        'email' => $user->email,
    ]);

    $existingResponse->assertRedirect()
        ->assertSessionHas('status');

    $existingMessage = session('status');

    $unknownResponse = $this->post('/recuperar-contrasena', [
        'email' => 'no-existe@pmbok.local',
    ]);

    $unknownResponse->assertRedirect()
        ->assertSessionHas('status', $existingMessage);

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

it('permite completar el restablecimiento de contraseña y acceder con la nueva clave', function (): void {
    $user = User::factory()->manager()->create([
        'email' => 'gerente1@pmbok.local',
        'password' => 'Anterior123!',
    ]);

    $this->post('/recuperar-contrasena', ['email' => $user->email]);

    $token = null;
    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use (&$token): bool {
        $token = $notification->token;

        return true;
    });

    $this->get('/restablecer-contrasena/'.$token.'?email='.urlencode($user->email))
        ->assertOk()
        ->assertSee('Restablecer contraseña');

    $this->post('/restablecer-contrasena', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NuevaClave2026!',
        'password_confirmation' => 'NuevaClave2026!',
    ])->assertRedirect(route('login'))
        ->assertSessionHas('status');

    expect(Hash::check('NuevaClave2026!', $user->fresh()->password))->toBeTrue();
    expect(AuditLog::query()->where('action', 'auth.password_reset_completed')->exists())->toBeTrue();

    $this->post('/iniciar-sesion', [
        'email' => $user->email,
        'password' => 'NuevaClave2026!',
    ])->assertRedirect(route('dashboard'));
});

it('rechaza un token inválido al intentar restablecer la contraseña', function (): void {
    $user = User::factory()->manager()->create(['email' => 'gerente1@pmbok.local']);

    $this->from('/restablecer-contrasena/invalido?email='.urlencode($user->email))
        ->post('/restablecer-contrasena', [
            'token' => 'token-falso',
            'email' => $user->email,
            'password' => 'NuevaClave2026!',
            'password_confirmation' => 'NuevaClave2026!',
        ])
        ->assertSessionHasErrors('email');
});
