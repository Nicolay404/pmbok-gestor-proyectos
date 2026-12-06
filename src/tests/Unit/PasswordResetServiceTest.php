<?php

use App\Models\AuditLog;
use App\Models\PasswordResetToken;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Services\AuditLogger;
use App\Services\PasswordResetService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec002Collections();
    Notification::fake();
});

it('emite un token con hash, envía notificación y audita la solicitud para un usuario activo', function (): void {
    $user = User::factory()->manager()->create(['email' => 'gerente1@pmbok.local']);
    $service = new PasswordResetService(new AuditLogger);

    $service->requestReset('  GERENTE1@PMBOK.LOCAL ');

    Notification::assertSentTo($user, ResetPasswordNotification::class);

    $record = PasswordResetToken::query()->where('email', 'gerente1@pmbok.local')->first();
    expect($record)->not->toBeNull()
        ->and($record->expires_at->isFuture())->toBeTrue();

    $log = AuditLog::query()->where('action', 'auth.password_reset_requested')->first();
    expect($log)->not->toBeNull()
        ->and($log->actor_id)->toBe((string) $user->getKey())
        ->and($log->after)->not->toHaveKey('token');
});

it('no envía notificación ni crea token para correos inexistentes o usuarios inactivos', function (): void {
    $inactive = User::factory()->manager()->inactive()->create(['email' => 'inactivo@pmbok.local']);
    $service = new PasswordResetService(new AuditLogger);

    $service->requestReset('desconocido@pmbok.local');
    $service->requestReset($inactive->email);

    Notification::assertNothingSent();
    expect(PasswordResetToken::query()->count())->toBe(0);
});

it('restablece la contraseña con token válido, invalida el token y registra auditoría sin secretos', function (): void {
    $user = User::factory()->manager()->create([
        'email' => 'gerente1@pmbok.local',
        'password' => 'Anterior123!',
    ]);
    $service = new PasswordResetService(new AuditLogger);
    $capturedToken = null;

    $service->requestReset($user->email);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use (&$capturedToken): bool {
        $capturedToken = $notification->token;

        return true;
    });

    expect($capturedToken)->not->toBeNull();

    $ok = $service->resetPassword($user->email, (string) $capturedToken, 'NuevaClave456!');

    expect($ok)->toBeTrue()
        ->and(Hash::check('NuevaClave456!', $user->fresh()->password))->toBeTrue()
        ->and(PasswordResetToken::query()->where('email', $user->email)->exists())->toBeFalse();

    // Un segundo intento con el mismo token debe fallar (un solo uso)
    expect($service->resetPassword($user->email, (string) $capturedToken, 'OtraClave789!'))->toBeFalse();

    $log = AuditLog::query()->where('action', 'auth.password_reset_completed')->first();
    expect($log)->not->toBeNull()
        ->and($log->after)->not->toHaveKey('password')
        ->and($log->after)->not->toHaveKey('token');
});

it('rechaza un token expirado o perteneciente a un usuario desactivado', function (): void {
    $user = User::factory()->manager()->create(['email' => 'expira@pmbok.local']);
    PasswordResetToken::query()->create([
        'email' => $user->email,
        'token' => Hash::make('token-expirado'),
        'created_at' => now()->subMinutes(90),
        'expires_at' => now()->subMinutes(30),
    ]);

    $service = new PasswordResetService(new AuditLogger);

    expect($service->resetPassword($user->email, 'token-expirado', 'NuevaClave456!'))->toBeFalse();

    $inactive = User::factory()->manager()->inactive()->create(['email' => 'baja@pmbok.local']);
    PasswordResetToken::query()->create([
        'email' => $inactive->email,
        'token' => Hash::make('token-vigente'),
        'created_at' => now(),
        'expires_at' => now()->addMinutes(60),
    ]);

    expect($service->resetPassword($inactive->email, 'token-vigente', 'NuevaClave456!'))->toBeFalse();
});

it('construye el correo de recuperación en español con enlace firmado hacia restablecer contraseña', function (): void {
    $user = User::factory()->manager()->create(['email' => 'correo@pmbok.local']);
    $notification = new ResetPasswordNotification('tok-123', 'correo@pmbok.local', 60);

    $mail = $notification->toMail($user);

    expect($notification->via($user))->toBe(['mail'])
        ->and($mail->subject)->toContain('Recuperación de contraseña')
        ->and($mail->actionUrl)->toContain('/restablecer-contrasena/tok-123')
        ->and($mail->actionUrl)->toContain('correo%40pmbok.local');
});
