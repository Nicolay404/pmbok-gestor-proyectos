<?php

namespace App\Http\Controllers;

use App\Enums\BaselineKind;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Services\BaselineService;
use App\Services\PlanningService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Líneas base congeladas del proyecto: versión vigente con su aprobación de origen y el detalle (historia 5).
 */
class BaselineController extends Controller
{
    public function __construct(
        private readonly PlanningService $planning,
        private readonly BaselineService $baselines,
    ) {}

    public function index(Project $project): View
    {
        Gate::authorize('view', $project);

        $plan = $this->planning->forProject($project);
        $current = [];
        foreach (BaselineKind::cases() as $kind) {
            $current[$kind->value] = $this->baselines->current($project, $kind);
        }

        return view('projects.planning.baselines.index', [
            'project' => $project,
            'plan' => $plan,
            'baselines' => $current,
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }
}
