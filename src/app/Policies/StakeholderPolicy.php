<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;

/**
 * Registro de interesados (specs/004-fase-inicio/contracts/rutas.md, matriz de permisos).
 * Solo el gerente asignado con el proyecto Activo, en cualquier fase (FR-004, FR-019). Ver usa `ProjectPolicy::view`.
 */
class StakeholderPolicy
{
    public function __construct(
        private readonly ProjectPolicy $projects,
    ) {}

    public function create(User $user, Project $project): bool
    {
        return $this->projects->work($user, $project);
    }

    public function update(User $user, Stakeholder $stakeholder): bool
    {
        $project = $stakeholder->project;

        return $project !== null && $this->projects->work($user, $project);
    }

    public function deactivate(User $user, Stakeholder $stakeholder): bool
    {
        return $this->update($user, $stakeholder);
    }

    public function reactivate(User $user, Stakeholder $stakeholder): bool
    {
        return $this->update($user, $stakeholder);
    }

    public function delete(User $user, Stakeholder $stakeholder): bool
    {
        return $this->update($user, $stakeholder);
    }
}
