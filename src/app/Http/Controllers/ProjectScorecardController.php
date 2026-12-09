<?php

namespace App\Http\Controllers;

use App\Enums\BscPerspective;
use App\Enums\StakeholderStatus;
use App\Http\Requests\ProjectScorecardFilterRequest;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\BalancedScorecardService;
use App\Services\DashboardLayoutService;
use App\Services\KpiSettingsService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectScorecardController extends Controller
{
    public function __construct(
        private readonly BalancedScorecardService $bscService,
        private readonly DashboardLayoutService $layoutService,
        private readonly KpiSettingsService $kpiSettings,
    ) {}

    public function show(ProjectScorecardFilterRequest $request, Project $project): View
    {
        Gate::authorize('cmi.view-project', $project);

        /** @var User $user */
        $user = $request->user();
        /** @var array{corte?: string|null, desde?: string|null, hasta?: string|null, perspectiva?: string|null, vista?: string|null} $validated */
        $validated = $request->validated();

        $layoutData = $this->layoutService->resolve($user, 'project', $validated['vista'] ?? null);
        $effectiveFilters = array_merge($layoutData['active_filters'], array_filter(
            $validated,
            static fn (mixed $v, string $k): bool => $k !== 'vista' && $v !== null && $v !== '',
            ARRAY_FILTER_USE_BOTH,
        ));

        $bsc = $this->bscService->forProject($project, $effectiveFilters);
        $operational = $this->kpiSettings->operationalThresholds();

        $activeStakeholders = Stakeholder::query()
            ->where('project_id', $project->getProjectId())
            ->where('status', StakeholderStatus::Active->value)
            ->orderBy('name')
            ->get();

        $teamMembers = TeamMember::query()
            ->where('project_id', $project->getProjectId())
            ->orderBy('name')
            ->get();

        $widgets = $layoutData['visible_definitions'];
        if ($bsc->perspectiveFilter !== null) {
            $selectedWidgetId = $bsc->perspectiveFilter->widgetId();
            $perspectiveIds = array_map(static fn (BscPerspective $p): string => $p->widgetId(), BscPerspective::ordered());
            $widgets = array_values(array_filter(
                $widgets,
                static fn ($widget): bool => ! in_array($widget->id, $perspectiveIds, true) || $widget->id === $selectedWidgetId,
            ));
        }

        return view('scorecards.project', [
            'scorecard' => $bsc->base,
            'bsc' => $bsc,
            'widgets' => $widgets,
            'layoutData' => $layoutData,
            'perspectives' => BscPerspective::ordered(),
            'activeStakeholders' => $activeStakeholders,
            'teamMembers' => $teamMembers,
            'canRecordMeasurements' => Gate::allows('cmi.record-measurements', $project),
            'thresholds' => [
                'warning' => $operational['phase_days_warning'],
                'critical' => $operational['phase_days_critical'],
            ],
        ]);
    }
}
