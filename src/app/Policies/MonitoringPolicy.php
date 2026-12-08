<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Autorización de la fase de Seguimiento, control y cambios (spec 008, contracts/rutas.md).
 * Delega el aislamiento por proyecto en ProjectPolicy (Constitución II).
 */
class MonitoringPolicy
{
    public function __construct(
        private readonly ProjectPolicy $projects,
    ) {}

    public function view(User $user, Project $project): bool
    {
        return $this->projects->view($user, $project);
    }

    public function manageEvm(User $user, Project $project): bool
    {
        return $this->projects->work($user, $project);
    }

    public function manageChanges(User $user, Project $project): bool
    {
        return $this->projects->work($user, $project);
    }

    public function manageRiskFollowup(User $user, Project $project): bool
    {
        return $this->projects->work($user, $project);
    }

    public function manageLessons(User $user, Project $project): bool
    {
        return $this->projects->work($user, $project);
    }
}
