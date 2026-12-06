<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\AuthService;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec002Collections();
});

it('autentica a un usuario activo normalizando el correo y registra auditoría sin contraseña', function (): void {
    $user = User::factory()->superadmin()->create([
        'email' => 'pmo@pmbok.local',
        'password' => 'Secreta123!',
    ]);

    $service = new AuthService(new AuditLogger);

    $result = $service->attemptLogin('  PMO@PMBOK.LOCAL  ', 'Secreta123!');

    expect($result)->toBe(AuthService::RESULT_SUCCEEDED)
        ->and(Auth::id())->toBe((string) $user->getKey());

    $log = AuditLog::query()->where('action', 'auth.login_succeeded')->first();

    expect($log)->not->toBeNull()
        ->and($log->actor_id)->toBe((string) $user->getKey())
        ->and($log->subject_type)->toBe('user')
        ->and($log->subject_id)->toBe((string) $user->getKey())
        ->and($log->after)->not->toHaveKey('password');
});

it('rechaza credenciales incorrectas y registra el intento fallido en auditoría', function (): void {
    $user = User::factory()->manager()->create([
        'email' => 'gerente@pmbok.local',
        'password' => 'Correcta123!',
    ]);

    $service = new AuthService(new AuditLogger);

    $result = $service->attemptLogin('gerente@pmbok.local', 'Incorrecta!');

    expect($result)->toBe(AuthService::RESULT_INVALID_CREDENTIALS)
        ->and(Auth::check())->toBeFalse();

    $log = AuditLog::query()->where('action', 'auth.login_failed')->first();

    expect($log)->not->toBeNull()
        ->and($log->actor_id)->toBe((string) $user->getKey())
        ->and($log->after)->toMatchArray([
            'email' => 'gerente@pmbok.local',
            'reason' => 'invalid_credentials',
        ])
        ->and($log->after)->not->toHaveKey('password');
});

it('rechaza un usuario inexistente registrando el intento fallido sin actor', function (): void {
    $service = new AuthService(new AuditLogger);

    $result = $service->attemptLogin('noexiste@pmbok.local', 'Cualquiera123!');

    expect($result)->toBe(AuthService::RESULT_INVALID_CREDENTIALS)
        ->and(Auth::check())->toBeFalse();

    $log = AuditLog::query()->where('action', 'auth.login_failed')->first();

    expect($log)->not->toBeNull()
        ->and($log->actor_id)->toBeNull()
        ->and($log->subject_id)->toBe('unknown');
});

it('rechaza a un usuario desactivado aunque conozca su contraseña', function (): void {
    $user = User::factory()->manager()->inactive()->create([
        'email' => 'inactivo@pmbok.local',
        'password' => 'Secreta123!',
    ]);

    $service = new AuthService(new AuditLogger);

    $result = $service->attemptLogin('inactivo@pmbok.local', 'Secreta123!');

    expect($result)->toBe(AuthService::RESULT_INACTIVE)
        ->and(Auth::check())->toBeFalse();

    $log = AuditLog::query()->where('action', 'auth.login_failed')->first();

    expect($log)->not->toBeNull()
        ->and($log->actor_id)->toBe((string) $user->getKey())
        ->and($log->after)->toMatchArray(['reason' => 'account_inactive']);
});

it('cierra la sesión y registra auth.logout en auditoría', function (): void {
    $user = User::factory()->manager()->create();
    Auth::login($user);

    $service = new AuthService(new AuditLogger);
    $service->logout($user);

    expect(Auth::check())->toBeFalse();

    $log = AuditLog::query()->where('action', 'auth.logout')->first();

    expect($log)->not->toBeNull()
        ->and($log->actor_id)->toBe((string) $user->getKey())
        ->and($log->subject_id)->toBe((string) $user->getKey());
});
