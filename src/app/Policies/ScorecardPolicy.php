<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Autorización de cuadros de mando por rol y por proyecto (constitución II, specs 005 y 010).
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

    public function configureKpis(User $user): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }

    public function configureDefaults(User $user): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }

    public function exportPortfolio(User $user): bool
    {
        return $this->viewPortfolio($user);
    }

    public function exportProject(User $user, Project $project): bool
    {
        return $this->viewProject($user, $project);
    }

    /**
     * Permite registrar o eliminar evaluaciones de satisfacción, sesiones de capacitación y cortes manuales de CMI.
     * Solo el gerente asignado mientras el proyecto está activo; el Superadmin mantiene modo solo lectura.
     */
    public function recordMeasurements(User $user, Project $project): bool
    {
        return $user->isActive()
            && $user->isManager()
            && $project->status->allowsWork()
            && $project->getProjectManagerId() === (string) $user->getKey();
    }

    public function personalize(User $user, string $scope): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($scope === 'portfolio') {
            return $user->isSuperadmin();
        }

        return $scope === 'project' && ($user->isSuperadmin() || $user->isManager());
    }
}
