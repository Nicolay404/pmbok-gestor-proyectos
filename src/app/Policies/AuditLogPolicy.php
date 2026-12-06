<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

/**
 * La bitácora de auditoría es de solo lectura para el Superadmin y solo anexado en todo el sistema.
 */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $auditLog): bool
    {
        return false;
    }
}
