<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\CmiWidgetCatalog;
use App\Services\ProjectScorecardService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectScorecardController extends Controller
{
    public function __construct(
        private readonly ProjectScorecardService $scorecardService,
        private readonly CmiWidgetCatalog $widgetCatalog,
    ) {}

    public function show(Project $project): View
    {
        Gate::authorize('cmi.view-project', $project);

        return view('scorecards.project', [
            'scorecard' => $this->scorecardService->forProject($project),
            'widgets' => $this->widgetCatalog->forProject(),
            'thresholds' => [
                'warning' => (int) config('cmi.thresholds.phase_days_warning', 15),
                'critical' => (int) config('cmi.thresholds.phase_days_critical', 30),
            ],
        ]);
    }
}
