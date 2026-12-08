<?php

namespace App\Policies;

use App\Enums\Phase;
use App\Models\Project;
use App\Models\User;

/**
 * Fase de Ejecución (specs/007-fase-ejecucion/research.md R9). Ver usa `ProjectPolicy::view`.
 * Se autoriza con `Gate::authorize('manage', [Task::class, $project])`, como la 006 con `ProjectPlan`.
 */
class TaskPolicy
{
    public function __construct(
        private readonly ProjectPolicy $projects,
    ) {}

    /**
     * Tareas, registros de trabajo, incidentes y entregas: gerente asignado con el proyecto Activo, en Ejecución o en
     * Seguimiento y control (FR-020).
     */
    public function manage(User $user, Project $project): bool
    {
        return $this->projects->work($user, $project)
            && in_array($project->current_phase, [Phase::Execution, Phase::MonitoringControl], true);
    }
}
