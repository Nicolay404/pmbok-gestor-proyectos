<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Servicio reutilizable de escritura en la bitácora de auditoría (solo anexado).
 * Elimina recursivamente cualquier campo sensible antes de persistir.
 */
class AuditLogger
{
    /**
     * Claves que nunca deben persistirse en `before` ni `after`.
     *
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'remember_token',
        'token',
    ];

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(
        string $action,
        string $subjectType,
        string $subjectId,
        ?array $before,
        ?array $after,
        ?User $actor = null,
    ): void {
        $resolvedActor = $actor ?? $this->authenticatedUser();

        AuditLog::query()->create([
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'actor_id' => $resolvedActor !== null ? (string) $resolvedActor->getKey() : null,
            'actor' => $resolvedActor !== null ? [
                'id' => (string) $resolvedActor->getKey(),
                'name' => $resolvedActor->name,
                'email' => $resolvedActor->email,
                'role' => $resolvedActor->role->value,
            ] : null,
            'before' => $this->sanitizePayload($before),
            'after' => $this->sanitizePayload($after),
            'occurred_at' => now()->utc(),
        ]);
    }

    private function authenticatedUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    /**
     * @param  array<array-key, mixed>|null  $payload
     * @return array<array-key, mixed>|null
     */
    private function sanitizePayload(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        $clean = [];

        foreach ($payload as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->sanitizePayload($value);

                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}
