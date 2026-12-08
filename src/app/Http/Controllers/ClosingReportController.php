<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesClosing;
use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\StoreClosingReportRequest;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Services\Closing\ClosingReportBuilder;
use App\Services\ClosingDeliverableSync;
use App\Services\ClosingReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Informe final de cierre: cifras actuales, versiones guardadas y alta de una versión nueva (spec 009, US2).
 */
class ClosingReportController extends Controller
{
    use AuthorizesClosing;
    use HandlesPlanningActions;

    public function __construct(
        private readonly ClosingReportService $reports,
        private readonly ClosingReportBuilder $builder,
        private readonly ClosingDeliverableSync $sync,
    ) {}

    public function index(Project $project): View
    {
        $this->authorizeClosingView($project);

        $latest = $this->reports->latest($project);

        return view('projects.closing.report', [
            'project' => $project,
            'statuses' => ProjectStatusSetting::catalog(),
            'figures' => $project->status->allowsWork() ? $this->builder->build($project, now()->startOfDay()) : ($latest->figures ?? null),
            'live' => $project->status->allowsWork(),
            'latest' => $latest,
            'versions' => $this->reports->versions($project),
            'canManage' => Gate::allows('closing.manage', $project),
        ]);
    }

    public function show(Project $project, int $version): View
    {
        $this->authorizeClosingView($project);

        $report = $this->reports->find($project, $version);
        abort_if($report === null, 404);

        return view('projects.closing.report-version', [
            'project' => $project,
            'statuses' => ProjectStatusSetting::catalog(),
            'report' => $report,
        ]);
    }

    public function store(StoreClosingReportRequest $request, Project $project): RedirectResponse
    {
        $this->authorizeClosingManage($project);

        return $this->attempt($request, $project, 'closing.report', function ($actor) use ($request, $project): string {
            $report = $this->reports->save($project, (string) $request->input('conclusion'), $actor);
            $this->sync->sync($project, $actor);

            return 'Informe final guardado como versión '.$report->version.'.';
        });
    }
}
