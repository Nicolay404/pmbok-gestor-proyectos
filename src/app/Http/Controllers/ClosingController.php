<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesClosing;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\User;
use App\Services\Closing\ClosingConditions;
use App\Services\ClosingDeliverableSync;
use App\Services\StakeholderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Verificación de las condiciones de cierre y aprobación del cierre (spec 009, US1 y US4).
 */
class ClosingController extends Controller
{
    use AuthorizesClosing;

    public function __construct(
        private readonly ClosingConditions $conditions,
        private readonly ClosingDeliverableSync $sync,
        private readonly StakeholderService $stakeholders,
    ) {}

    public function index(Request $request, Project $project): View
    {
        $this->authorizeClosingView($project);

        $canManage = Gate::allows('closing.manage', $project);

        if ($canManage) {
            /** @var User $actor */
            $actor = $request->user();
            $this->sync->sync($project, $actor);
            $project = $project->fresh() ?? $project;
        }

        return view('projects.closing.index', [
            'project' => $project,
            'statuses' => ProjectStatusSetting::catalog(),
            'conditions' => $this->conditions->forProject($project),
            'missing' => $project->missingMandatory(),
            'activeStakeholders' => $this->stakeholders->activeFor($project),
            'canManage' => $canManage,
        ]);
    }
}
