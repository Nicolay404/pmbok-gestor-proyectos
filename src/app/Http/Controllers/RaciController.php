<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\UpdateRaciRequest;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Services\RaciService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Matriz RACI del proyecto (historia 6).
 */
class RaciController extends Controller
{
    use HandlesPlanningActions;

    public function __construct(
        private readonly RaciService $raci,
    ) {}

    public function index(Project $project): View
    {
        Gate::authorize('view', $project);

        return view('projects.planning.raci.index', [
            'project' => $project,
            'matrix' => $this->raci->matrix($project),
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }

    public function update(UpdateRaciRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($request, $project, 'raci.index', function ($actor) use ($request, $project): string {
            /** @var array<string, array<string, string|null>> $cells */
            $cells = $request->input('raci', []);
            $changed = $this->raci->save($project, $cells, $actor);

            return $changed === 0 ? 'La matriz no tenía cambios.' : "Matriz RACI guardada ({$changed} ".($changed === 1 ? 'celda' : 'celdas').').';
        });
    }
}
