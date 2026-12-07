<?php

namespace App\Http\Controllers;

use App\Data\CharterData;
use App\Enums\BudgetCategory;
use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\StoreBudgetLineRequest;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\ProjectStatusSetting;
use App\Services\BudgetService;
use App\Services\PlanningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Presupuesto del proyecto por partidas (historia 4).
 */
class BudgetController extends Controller
{
    use HandlesPlanningActions;

    public function __construct(
        private readonly PlanningService $planning,
        private readonly BudgetService $budget,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $plan = $this->planning->forProject($project);
        $lines = $plan !== null ? $plan->budget_lines : [];
        $activities = $plan !== null ? collect($plan->activities)->pluck('name', 'id')->all() : [];

        return view('projects.planning.budget.index', [
            'project' => $project,
            'plan' => $plan,
            'lines' => $lines,
            'activities' => $activities,
            'summary' => $this->budget->summary($project, $plan ?? new ProjectPlan),
            'categories' => BudgetCategory::cases(),
            'editing' => collect($lines)->firstWhere('id', (string) $request->query('partida', '')),
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }

    public function store(StoreBudgetLineRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($request, $project, 'budget.index', function ($actor) use ($request, $project): string {
            $this->budget->addLine($project, (int) $request->input('version'), $request->validated(), $actor);

            return 'Partida de '.CharterData::formatBudget(CharterData::budgetToCents((string) $request->input('amount'))).' registrada.';
        });
    }

    public function update(StoreBudgetLineRequest $request, Project $project, string $line): RedirectResponse
    {
        return $this->attempt($request, $project, 'budget.index', function ($actor) use ($request, $project, $line): string {
            $this->budget->updateLine($project, (int) $request->input('version'), $line, $request->validated(), $actor);

            return 'Partida actualizada.';
        });
    }

    public function destroy(Request $request, Project $project, string $line): RedirectResponse
    {
        Gate::authorize('editBaselines', [ProjectPlan::class, $project]);

        return $this->attempt($request, $project, 'budget.index', function ($actor) use ($request, $project, $line): string {
            $this->budget->deleteLine($project, (int) $request->input('version'), $line, $actor);

            return 'Partida eliminada del presupuesto.';
        });
    }
}
