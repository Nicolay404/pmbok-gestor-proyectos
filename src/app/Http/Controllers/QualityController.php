<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\StoreQualityCriterionRequest;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\ProjectStatusSetting;
use App\Models\QualityCriterion;
use App\Services\Planning\ScopeTree;
use App\Services\PlanningService;
use App\Services\QualityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Criterios de calidad y de aceptación del proyecto (historia 8).
 */
class QualityController extends Controller
{
    use HandlesPlanningActions;

    public function __construct(
        private readonly QualityService $quality,
        private readonly PlanningService $planning,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $plan = $this->planning->forProject($project);
        $criteria = $this->quality->forProject($project);

        return view('projects.planning.quality.index', [
            'project' => $project,
            'criteria' => $criteria,
            'editing' => $criteria->first(fn (QualityCriterion $criterion): bool => (string) $criterion->getKey() === (string) $request->query('criterio', '')),
            'scopeLabels' => ScopeTree::labels($plan !== null ? $plan->scope_items : []),
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }

    public function store(StoreQualityCriterionRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($request, $project, 'quality.index', function ($actor) use ($request, $project): string {
            $this->quality->create($project, $request->validated(), $actor);

            return 'Criterio añadido.';
        });
    }

    public function update(StoreQualityCriterionRequest $request, Project $project, QualityCriterion $criterion): RedirectResponse
    {
        return $this->attempt($request, $project, 'quality.index', function ($actor) use ($request, $criterion): string {
            $this->quality->update($criterion, $request->validated(), $actor);

            return 'Criterio actualizado.';
        });
    }

    public function destroy(Request $request, Project $project, QualityCriterion $criterion): RedirectResponse
    {
        Gate::authorize('manageRegisters', [ProjectPlan::class, $project]);

        return $this->attempt($request, $project, 'quality.index', function ($actor) use ($criterion): string {
            $this->quality->delete($criterion, $actor);

            return 'Criterio eliminado.';
        });
    }
}
