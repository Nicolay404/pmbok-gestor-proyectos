<?php

namespace App\Policies;

use App\Enums\Phase;
use App\Models\Project;
use App\Models\User;

/**
 * Planificación (specs/006-fase-planificacion/contracts/rutas.md, matriz de permisos). Ver usa `ProjectPolicy::view`.
 * El estado congelado del plan lo hace cumplir el servicio de forma atómica (research R14).
 */
class ProjectPlanPolicy
{
    public function __construct(
        private readonly ProjectPolicy $projects,
    ) {}

    /**
     * Enfoque, alcance, cronograma y presupuesto: gerente asignado, proyecto Activo y en Planificación (FR-025).
     */
    public function editBaselines(User $user, Project $project): bool
    {
        return $this->projects->work($user, $project) && $project->current_phase === Phase::Planning;
    }

    /**
     * Equipo, RACI, riesgos, comunicaciones y calidad: gerente asignado con el proyecto Activo, en cualquier fase (FR-023).
     */
    public function manageRegisters(User $user, Project $project): bool
    {
        return $this->projects->work($user, $project);
    }
}
