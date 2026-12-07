<?php

namespace App\Http\Controllers;

use App\Enums\RiskResponseStrategy;
use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\StoreRiskRequest;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\ProjectStatusSetting;
use App\Models\Risk;
use App\Services\RiskCategoryService;
use App\Services\RiskService;
use App\Services\StakeholderService;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Registro de riesgos del proyecto (historia 7).
 */
class RiskController extends Controller
{
    use HandlesPlanningActions;

    public function __construct(
        private readonly RiskService $risks,
        private readonly RiskCategoryService $categories,
        private readonly TeamService $team,
        private readonly StakeholderService $stakeholders,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $risks = $this->risks->forProject($project);
        $editing = $risks->first(fn (Risk $risk): bool => (string) $risk->getKey() === (string) $request->query('riesgo', ''));

        return view('projects.planning.risks.index', [
            'project' => $project,
            'risks' => $risks,
            'editing' => $editing,
            'categories' => $this->categories->active(),
            'strategies' => RiskResponseStrategy::cases(),
            'members' => $this->team->activeFor($project),
            'stakeholders' => $this->stakeholders->activeFor($project),
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }

    public function store(StoreRiskRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($request, $project, 'risks.index', function ($actor) use ($request, $project): string {
            $risk = $this->risks->create($project, $request->validated(), $actor);

            return "Riesgo registrado con severidad {$risk->severity} ({$risk->level->label()}).";
        });
    }

    public function update(StoreRiskRequest $request, Project $project, Risk $risk): RedirectResponse
    {
        return $this->attempt($request, $project, 'risks.index', function ($actor) use ($request, $risk): string {
            $this->risks->update($risk, $request->validated(), $actor);

            return "Riesgo actualizado: severidad {$risk->severity} ({$risk->level->label()}).";
        });
    }

    public function destroy(Request $request, Project $project, Risk $risk): RedirectResponse
    {
        Gate::authorize('manageRegisters', [ProjectPlan::class, $project]);

        return $this->attempt($request, $project, 'risks.index', function ($actor) use ($risk): string {
            $this->risks->delete($risk, $actor);

            return 'Riesgo eliminado del registro.';
        });
    }
}
