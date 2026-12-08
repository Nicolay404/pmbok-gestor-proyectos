<?php

namespace App\Http\Controllers;

use App\Enums\Phase;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Services\ChangeRequestService;
use App\Services\EarnedValueService;
use App\Services\LessonLearnedService;
use App\Services\RiskTrackingService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Resumen de la fase de Seguimiento, control y cambios (spec 008).
 */
class MonitoringController extends Controller
{
    public function __construct(
        private readonly EarnedValueService $evm,
        private readonly ChangeRequestService $changes,
        private readonly RiskTrackingService $riskTracking,
        private readonly LessonLearnedService $lessons,
    ) {}

    public function show(Project $project): View
    {
        Gate::authorize('monitoring.view', $project);

        return view('projects.monitoring.show', [
            'project' => $project,
            'statuses' => ProjectStatusSetting::catalog(),
            'report' => $this->evm->calculate($project),
            'snapshotsCount' => $this->evm->snapshotsFor($project)->count(),
            'changeCounts' => $this->changes->countsFor($project),
            'hasNoChangesDeclaration' => $this->changes->hasNoChangesDeclaration($project),
            'riskSummary' => $this->riskTracking->summaryFor($project),
            'lessonsCount' => $this->lessons->forProject($project)->count(),
            'deliverables' => $project->deliverablesFor(Phase::MonitoringControl),
        ]);
    }
}
