<?php

namespace App\Policies;

use App\Contracts\ProjectScoped;
use App\Models\User;

/**
 * Reglas reutilizables de aislamiento por proyecto y mínimo privilegio.
 * El Superadmin consulta todos los proyectos en modo lectura; el gerente solo opera los suyos.
 */
class ProjectScopePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && ($user->isSuperadmin() || $user->isManager());
    }

    public function view(User $user, ProjectScoped $resource): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->isSuperadmin()) {
            return true;
        }

        return $this->isAssignedManager($user, $resource);
    }

    public function manage(User $user, ProjectScoped $resource): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        return $this->isAssignedManager($user, $resource);
    }

    private function isAssignedManager(User $user, ProjectScoped $resource): bool
    {
        if (! $user->isManager()) {
            return false;
        }

        $managerId = $resource->getProjectManagerId();

        return $managerId !== null && $managerId === (string) $user->getKey();
    }
}
