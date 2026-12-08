<?php

namespace App\Http\Controllers;

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Exceptions\Phases\ProjectNotActive;
use App\Http\Requests\StoreLessonLearnedRequest;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\User;
use App\Services\LessonLearnedService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Lecciones aprendidas en curso vinculadas al proyecto (spec 008, US5).
 */
class LessonLearnedController extends Controller
{
    public function __construct(
        private readonly LessonLearnedService $lessons,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('monitoring.view', $project);

        $domainFilter = is_string($request->query('dominio')) ? $request->query('dominio') : null;
        $categoryFilter = is_string($request->query('categoria')) ? $request->query('categoria') : null;

        return view('projects.monitoring.lessons', [
            'project' => $project,
            'statuses' => ProjectStatusSetting::catalog(),
            'lessons' => $this->lessons->forProject($project, $domainFilter, $categoryFilter),
            'totalCount' => $this->lessons->forProject($project)->count(),
            'domainFilter' => $domainFilter,
            'categoryFilter' => $categoryFilter,
            'domains' => PerformanceDomain::cases(),
            'phases' => Phase::ordered(),
            'categories' => LessonCategory::cases(),
            'canManage' => Gate::allows('monitoring.manage-lessons', $project),
        ]);
    }

    public function store(StoreLessonLearnedRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('monitoring.manage-lessons', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->lessons->create($project, $request->validated(), $actor);
        } catch (ProjectNotActive $exception) {
            return back()->withErrors(['title' => $exception->getMessage()])->withInput();
        }

        return redirect()
            ->route('lessons.index', $project)
            ->with('status', 'Lección aprendida registrada correctamente.');
    }

    public function update(StoreLessonLearnedRequest $request, Project $project, LessonLearned $lesson): RedirectResponse
    {
        Gate::authorize('monitoring.manage-lessons', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->lessons->update($lesson, $request->validated(), $actor);
        } catch (ProjectNotActive $exception) {
            return back()->withErrors(['title' => $exception->getMessage()])->withInput();
        }

        return redirect()
            ->route('lessons.index', $project)
            ->with('status', 'Lección aprendida actualizada.');
    }

    public function destroy(Request $request, Project $project, LessonLearned $lesson): RedirectResponse
    {
        Gate::authorize('monitoring.manage-lessons', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->lessons->delete($lesson, $actor);
        } catch (ProjectNotActive $exception) {
            return back()->withErrors(['lesson' => $exception->getMessage()]);
        }

        return redirect()
            ->route('lessons.index', $project)
            ->with('status', 'Lección aprendida eliminada.');
    }
}
