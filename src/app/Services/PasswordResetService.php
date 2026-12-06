<?php

namespace App\Services;

use App\Models\PasswordResetToken;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Flujo de recuperación de contraseña nativo sobre MongoDB con tokens TTL de un solo uso.
 */
class PasswordResetService
{
    public const TOKEN_TTL_MINUTES = 60;

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function requestReset(string $email): void
    {
        $normalizedEmail = User::normalizeEmail($email);
        $user = User::query()->where('email', $normalizedEmail)->first();

        if ($user === null || ! $user->isActive()) {
            return;
        }

        $plainToken = Str::random(64);
        $now = now()->utc();

        PasswordResetToken::query()->where('email', $normalizedEmail)->delete();
        PasswordResetToken::query()->create([
            'email' => $normalizedEmail,
            'token' => Hash::make($plainToken),
            'created_at' => $now,
            'expires_at' => $now->copy()->addMinutes(self::TOKEN_TTL_MINUTES),
        ]);

        $user->notify(new ResetPasswordNotification(
            token: $plainToken,
            email: $normalizedEmail,
            expiresInMinutes: self::TOKEN_TTL_MINUTES,
        ));

        $this->auditLogger->record(
            action: 'auth.password_reset_requested',
            subjectType: 'user',
            subjectId: (string) $user->getKey(),
            before: null,
            after: ['email' => $normalizedEmail],
            actor: $user,
        );
    }

    public function resetPassword(string $email, string $token, string $newPassword): bool
    {
        $normalizedEmail = User::normalizeEmail($email);
        $user = User::query()->where('email', $normalizedEmail)->first();

        if ($user === null || ! $user->isActive()) {
            return false;
        }

        $record = PasswordResetToken::query()->where('email', $normalizedEmail)->first();

        if ($record === null || $record->expires_at->isPast() || ! Hash::check($token, $record->token)) {
            return false;
        }

        $user->password = $newPassword;
        $user->remember_token = Str::random(60);
        $user->save();

        PasswordResetToken::query()->where('email', $normalizedEmail)->delete();

        $this->auditLogger->record(
            action: 'auth.password_reset_completed',
            subjectType: 'user',
            subjectId: (string) $user->getKey(),
            before: null,
            after: ['password_changed' => true],
            actor: $user,
        );

        return true;
    }
}
