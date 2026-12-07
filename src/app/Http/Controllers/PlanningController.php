<?php

namespace App\Http\Controllers;

use App\Enums\BaselineKind;
use App\Enums\DevelopmentApproach;
use App\Enums\Phase;
use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\SetApproachRequest;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Services\BaselineService;
use App\Services\PlanningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Resumen de la planificación del proyecto y elección del enfoque de desarrollo (historia 1).
 */
class PlanningController extends Controller
{
    use HandlesPlanningActions;

    /**
     * Artefacto desde el que se completa cada entregable de la parte P1: ruta y texto del enlace.
     */
    private const array ARTIFACTS = [
        'development_approach' => ['planning.show', 'Elegir el enfoque'],
        'scope_wbs' => ['scope.index', 'Ir al alcance'],
        'schedule' => ['schedule.index', 'Ir al cronograma'],
        'cost_baseline' => ['budget.index', 'Ir al presupuesto'],
    ];

    public function __construct(
        private readonly PlanningService $planning,
        private readonly BaselineService $baselines,
    ) {}

    public function show(Project $project): View
    {
        Gate::authorize('view', $project);

        $plan = $this->planning->forProject($project);
        $versions = [];
        foreach (BaselineKind::cases() as $kind) {
            $versions[$kind->value] = $this->baselines->current($project, $kind);
        }

        return view('projects.planning.show', [
            'project' => $project,
            'plan' => $plan,
            'deliverables' => $project->deliverablesFor(Phase::Planning),
            'artifacts' => self::ARTIFACTS,
            'baselines' => $versions,
            'approaches' => DevelopmentApproach::cases(),
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }

    public function approach(SetApproachRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($request, $project, 'planning.show', function ($actor) use ($request, $project): string {
            $approach = DevelopmentApproach::from((string) $request->input('approach'));
            $this->planning->setApproach($project, (int) $request->input('version'), $approach, (string) $request->input('approach_rationale'), $actor);

            return "Enfoque {$approach->label()} guardado.";
        });
    }
}
