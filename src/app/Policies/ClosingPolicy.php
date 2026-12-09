<?php

namespace App\Policies;

use App\Enums\Phase;
use App\Models\Project;
use App\Models\User;

/**
 * Autorización de la fase de Cierre (spec 009, contracts/rutas.md). Delega el aislamiento por proyecto en
 * ProjectPolicy (Constitución II). Ver solo existe en Cierre y con el proyecto ya Cerrado; escribir, solo Activo en Cierre.
 */
class ClosingPolicy
{
    public function __construct(
        private readonly ProjectPolicy $projects,
    ) {}

    public function view(User $user, Project $project): bool
    {
        return $project->current_phase === Phase::Closing && $this->projects->view($user, $project);
    }

    public function manage(User $user, Project $project): bool
    {
        return $project->current_phase === Phase::Closing && $this->projects->work($user, $project);
    }
}
