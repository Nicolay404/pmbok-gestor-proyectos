<?php

namespace App\Policies;

use App\Enums\Phase;
use App\Models\Project;
use App\Models\User;

/**
 * Acta de constitución (specs/004-fase-inicio/contracts/rutas.md, matriz de permisos).
 * Solo el gerente asignado, con el proyecto Activo y en Inicio (FR-015, FR-019). Ver usa `ProjectPolicy::view`.
 */
class ProjectCharterPolicy
{
    public function __construct(
        private readonly ProjectPolicy $projects,
    ) {}

    public function edit(User $user, Project $project): bool
    {
        return $this->projects->work($user, $project) && $project->current_phase === Phase::Initiation;
    }

    public function decide(User $user, Project $project): bool
    {
        return $this->edit($user, $project);
    }

    public function reopen(User $user, Project $project): bool
    {
        return $this->edit($user, $project);
    }
}
