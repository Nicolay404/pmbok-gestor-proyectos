<?php

namespace App\Http\Controllers;

use App\Enums\Phase;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Resumen de la fase de Ejecución: estado de sus cuatro entregables con enlace a cada artefacto.
 */
class ExecutionController extends Controller
{
    public function show(Project $project): View
    {
        Gate::authorize('view', $project);

        return view('projects.execution.show', [
            'project' => $project,
            'beforeExecution' => $project->current_phase->isBefore(Phase::Execution),
            'deliverables' => collect($project->deliverablesFor(Phase::Execution))->sortBy('order')->values()->all(),
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }
}
