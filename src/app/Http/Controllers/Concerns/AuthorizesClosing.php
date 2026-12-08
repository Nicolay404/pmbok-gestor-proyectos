<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\Phase;
use App\Models\Project;
use Illuminate\Support\Facades\Gate;

/**
 * Autorización común de las pantallas de Cierre (spec 009, contracts/rutas.md): primero el aislamiento por proyecto
 * (403 a quien no puede ver el proyecto), luego 404 si el proyecto aún no llegó a Cierre.
 */
trait AuthorizesClosing
{
    protected function authorizeClosingView(Project $project): void
    {
        Gate::authorize('view', $project);
        abort_unless($project->current_phase === Phase::Closing, 404);
        Gate::authorize('closing.view', $project);
    }

    protected function authorizeClosingManage(Project $project): void
    {
        Gate::authorize('view', $project);
        abort_unless($project->current_phase === Phase::Closing, 404);
        Gate::authorize('closing.manage', $project);
    }
}
