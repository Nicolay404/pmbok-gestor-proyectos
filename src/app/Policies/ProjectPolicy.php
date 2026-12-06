<?php

namespace App\Policies;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;

/**
 * Autorización por proyecto (constitución II; matriz en specs/003-portafolio-fases/contracts/rutas.md).
 * Ver y gestionar delegan en la ProjectScopePolicy de la spec 002; el resto son reglas de la spec 003.
 */
class ProjectPolicy
{
    public function __construct(
        private readonly ProjectScopePolicy $scope,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->scope->viewAny($user);
    }

    public function view(User $user, Project $project): bool
    {
        return $this->scope->view($user, $project);
    }

    public function create(User $user): bool
    {
        return $this->isActiveSuperadmin($user);
    }

    /**
     * Editar datos y reasignar gerente: solo el Superadmin y nunca en un proyecto Cerrado o Cancelado (FR-002).
     */
    public function update(User $user, Project $project): bool
    {
        return $this->isActiveSuperadmin($user) && ! $project->status->isFinal();
    }

    public function changeStatus(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }

    /**
     * Completar entregables y registrar aprobaciones: solo el gerente asignado en un proyecto Activo.
     */
    public function work(User $user, Project $project): bool
    {
        return $this->scope->manage($user, $project) && $project->status->allowsWork();
    }

    /**
     * Retroceder de fase: solo el Superadmin, en un proyecto Activo y fuera de Inicio (FR-006a).
     */
    public function retreat(User $user, Project $project): bool
    {
        return $this->isActiveSuperadmin($user)
            && $project->status === ProjectStatus::Active
            && $project->current_phase->previous() !== null;
    }

    public function downloadEvidence(User $user, Project $project): bool
    {
        return $this->view($user, $project);
    }

    private function isActiveSuperadmin(User $user): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }
}
