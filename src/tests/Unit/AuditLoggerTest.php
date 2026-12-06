<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec002Collections();
});

it('registra una entrada usando el usuario autenticado cuando no se pasa actor explícito', function (): void {
    $superadmin = User::factory()->superadmin()->create([
        'name' => 'Ana PMO',
        'email' => 'pmo@pmbok.local',
    ]);
    Auth::login($superadmin);

    $logger = new AuditLogger;
    $logger->record(
        action: 'project.created',
        subjectType: 'project',
        subjectId: 'proj-001',
        before: null,
        after: ['name' => 'Sistema ERP', 'phase' => 'inicio'],
    );

    $entry = AuditLog::query()->first();

    expect($entry)->not->toBeNull()
        ->and($entry->action)->toBe('project.created')
        ->and($entry->subject_type)->toBe('project')
        ->and($entry->subject_id)->toBe('proj-001')
        ->and($entry->actor_id)->toBe((string) $superadmin->getKey())
        ->and($entry->actor)->toMatchArray([
            'name' => 'Ana PMO',
            'email' => 'pmo@pmbok.local',
            'role' => 'superadmin',
        ])
        ->and($entry->before)->toBeNull()
        ->and($entry->after)->toBe(['name' => 'Sistema ERP', 'phase' => 'inicio'])
        ->and($entry->occurred_at)->not->toBeNull();
});

it('elimina recursivamente contraseñas y tokens sensibles antes de persistir', function (): void {
    $logger = new AuditLogger;

    $logger->record(
        action: 'user.created',
        subjectType: 'user',
        subjectId: 'u-123',
        before: [
            'password' => 'vieja',
            'nested' => ['token' => 'secreto', 'label' => 'ok'],
        ],
        after: [
            'name' => 'Carlos',
            'password' => 'nueva',
            'password_confirmation' => 'nueva',
            'remember_token' => 'rem',
            'nested' => ['current_password' => 'x', 'role' => 'manager'],
        ],
    );

    $entry = AuditLog::query()->first();

    expect($entry->before)->toBe(['nested' => ['label' => 'ok']])
        ->and($entry->after)->toBe([
            'name' => 'Carlos',
            'nested' => ['role' => 'manager'],
        ]);
});

it('impide modificar o eliminar registros de auditoría existentes en el modelo', function (): void {
    $logger = new AuditLogger;
    $logger->record('user.created', 'user', 'u-1', null, ['name' => 'Inmutable']);

    $entry = AuditLog::query()->firstOrFail();

    expect(function () use ($entry): void {
        $entry->action = 'alterada';
        $entry->save();
    })->toThrow(LogicException::class);

    expect(fn () => $entry->delete())->toThrow(LogicException::class);
    expect(AuditLog::query()->count())->toBe(1);
});
