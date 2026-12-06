<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Gestiona inicio y cierre de sesión aplicando normalización, control de cuenta activa y auditoría.
 */
class AuthService
{
    public const RESULT_SUCCEEDED = 'succeeded';

    public const RESULT_INVALID_CREDENTIALS = 'invalid_credentials';

    public const RESULT_INACTIVE = 'inactive';

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function attemptLogin(string $email, string $password, bool $remember = false): string
    {
        $normalizedEmail = User::normalizeEmail($email);
        $user = User::query()->where('email', $normalizedEmail)->first();

        if ($user !== null && ! $user->isActive()) {
            $this->auditLogger->record(
                action: 'auth.login_failed',
                subjectType: 'user',
                subjectId: (string) $user->getKey(),
                before: null,
                after: [
                    'email' => $normalizedEmail,
                    'reason' => 'account_inactive',
                ],
                actor: $user,
            );

            return self::RESULT_INACTIVE;
        }

        if (! Auth::attempt(['email' => $normalizedEmail, 'password' => $password], $remember)) {
            $this->auditLogger->record(
                action: 'auth.login_failed',
                subjectType: 'user',
                subjectId: $user !== null ? (string) $user->getKey() : 'unknown',
                before: null,
                after: [
                    'email' => $normalizedEmail,
                    'reason' => 'invalid_credentials',
                ],
                actor: $user,
            );

            return self::RESULT_INVALID_CREDENTIALS;
        }

        /** @var User $authenticated */
        $authenticated = Auth::user();

        $this->auditLogger->record(
            action: 'auth.login_succeeded',
            subjectType: 'user',
            subjectId: (string) $authenticated->getKey(),
            before: null,
            after: [
                'email' => $authenticated->email,
                'role' => $authenticated->role->value,
            ],
            actor: $authenticated,
        );

        return self::RESULT_SUCCEEDED;
    }

    public function logout(User $user): void
    {
        $this->auditLogger->record(
            action: 'auth.logout',
            subjectType: 'user',
            subjectId: (string) $user->getKey(),
            before: null,
            after: ['email' => $user->email],
            actor: $user,
        );

        Auth::logout();
    }
}
