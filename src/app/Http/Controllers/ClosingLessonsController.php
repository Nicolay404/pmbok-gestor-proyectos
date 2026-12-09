<?php

namespace App\Http\Controllers;

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Exceptions\Phases\ProjectNotActive;
use App\Http\Controllers\Concerns\AuthorizesClosing;
use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\StoreLessonLearnedRequest;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Services\ClosingDeliverableSync;
use App\Services\LessonConsolidationService;
use App\Services\LessonLearnedService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Consolidación de las lecciones aprendidas durante el cierre (spec 009, US3).
 */
class ClosingLessonsController extends Controller
{
    use AuthorizesClosing;
    use HandlesPlanningActions;

    public function __construct(
        private readonly LessonConsolidationService $consolidation,
        private readonly LessonLearnedService $lessons,
        private readonly ClosingDeliverableSync $sync,
    ) {}

    public function index(Project $project): View
    {
        $this->authorizeClosingView($project);

        return view('projects.closing.lessons', [
            'project' => $project,
            'statuses' => ProjectStatusSetting::catalog(),
            'groups' => $this->consolidation->grouped($project),
            'consolidation' => $this->consolidation->current($project),
            'isCurrent' => $this->consolidation->isCurrent($project),
            'domains' => PerformanceDomain::cases(),
            'phases' => Phase::ordered(),
            'categories' => LessonCategory::cases(),
            'canManage' => Gate::allows('closing.manage', $project),
        ]);
    }

    public function store(StoreLessonLearnedRequest $request, Project $project): RedirectResponse
    {
        $this->authorizeClosingManage($project);

        return $this->attempt($request, $project, 'closing.lessons', function ($actor) use ($request, $project): string {
            try {
                $this->lessons->create($project, $request->validated(), $actor);
            } catch (ProjectNotActive $exception) {
                abort(403, $exception->getMessage());
            }

            $this->sync->sync($project, $actor);

            return 'Lección aprendida registrada.';
        });
    }

    public function confirm(Request $request, Project $project): RedirectResponse
    {
        $this->authorizeClosingManage($project);

        return $this->attempt($request, $project, 'closing.lessons', function ($actor) use ($project): string {
            $consolidation = $this->consolidation->confirm($project, $actor);
            $this->sync->sync($project, $actor);

            return 'Consolidación confirmada con '.$consolidation->lessons_count.' lección(es).';
        });
    }
}
