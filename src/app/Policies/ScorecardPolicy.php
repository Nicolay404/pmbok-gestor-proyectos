<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Autorización de cuadros de mando por rol y por proyecto (constitución II, contracts/rutas-y-politicas.md).
 */
class ScorecardPolicy
{
    public function __construct(
        private readonly ProjectPolicy $projectPolicy,
    ) {}

    public function viewIndex(User $user): bool
    {
        return $user->isActive() && ($user->isSuperadmin() || $user->isManager());
    }

    public function viewPortfolio(User $user): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }

    public function viewProject(User $user, Project $project): bool
    {
        return $this->projectPolicy->view($user, $project);
    }
}
