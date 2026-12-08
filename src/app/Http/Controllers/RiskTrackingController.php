<?php

namespace App\Http\Controllers;

use App\Enums\RiskStatus;
use App\Exceptions\Phases\ProjectNotActive;
use App\Http\Requests\RecordRiskFollowupRequest;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\Risk;
use App\Models\User;
use App\Services\RiskService;
use App\Services\RiskTrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Seguimiento de riesgos sobre el registro existente de Planificación (spec 008, US4).
 */
class RiskTrackingController extends Controller
{
    public function __construct(
        private readonly RiskService $risks,
        private readonly RiskTrackingService $tracking,
    ) {}

    public function index(Project $project): View
    {
        Gate::authorize('monitoring.view', $project);

        return view('projects.monitoring.risks', [
            'project' => $project,
            'statuses' => ProjectStatusSetting::catalog(),
            'risks' => $this->risks->forProject($project),
            'summary' => $this->tracking->summaryFor($project),
            'riskStatuses' => RiskStatus::cases(),
            'canManage' => Gate::allows('monitoring.manage-risks', $project),
        ]);
    }

    public function store(RecordRiskFollowupRequest $request, Project $project, Risk $risk): RedirectResponse
    {
        Gate::authorize('monitoring.manage-risks', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->tracking->recordFollowup($risk, $request->validated(), $actor);
        } catch (ProjectNotActive $exception) {
            return back()->withErrors(['status' => $exception->getMessage()])->withInput();
        }

        return redirect()
            ->route('risk-tracking.index', $project)
            ->with('status', 'Seguimiento del riesgo registrado correctamente.');
    }
}
