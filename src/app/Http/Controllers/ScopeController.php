<?php

namespace App\Http\Controllers;

use App\Enums\ScopeItemKind;
use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\MoveScopeItemRequest;
use App\Http\Requests\SaveScopeStatementRequest;
use App\Http\Requests\StoreScopeItemRequest;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\ProjectStatusSetting;
use App\Services\Planning\ScopeTree;
use App\Services\PlanningService;
use App\Services\ScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Alcance del proyecto: declaración, EDT y backlog (historia 2).
 */
class ScopeController extends Controller
{
    use HandlesPlanningActions;

    public function __construct(
        private readonly PlanningService $planning,
        private readonly ScopeService $scope,
    ) {}

    public function index(Project $project): View
    {
        Gate::authorize('view', $project);

        $plan = $this->planning->forProject($project);
        $items = $plan !== null ? $plan->scope_items : [];

        return view('projects.planning.scope.index', [
            'project' => $project,
            'plan' => $plan,
            'outline' => ScopeTree::outline($items),
            'backlog' => ScopeTree::backlog($items),
            'showWbs' => $plan?->approach?->allowsKind(ScopeItemKind::Wbs) === true || ScopeTree::outline($items) !== [],
            'showBacklog' => $plan?->approach?->allowsKind(ScopeItemKind::Backlog) === true || ScopeTree::backlog($items) !== [],
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }

    public function statement(SaveScopeStatementRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($request, $project, 'scope.index', function ($actor) use ($request, $project): string {
            $this->scope->saveStatement(
                $project,
                (int) $request->input('version'),
                $request->input('included'),
                $request->input('excluded'),
                $actor,
            );

            return 'Declaración de alcance guardada.';
        });
    }

    public function store(StoreScopeItemRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($request, $project, 'scope.index', function ($actor) use ($request, $project): string {
            $this->scope->addItem($project, (int) $request->input('version'), $request->validated(), $actor);

            return 'Elemento «'.trim((string) $request->input('name')).'» añadido al alcance.';
        });
    }

    public function update(StoreScopeItemRequest $request, Project $project, string $item): RedirectResponse
    {
        return $this->attempt($request, $project, 'scope.index', function ($actor) use ($request, $project, $item): string {
            $this->scope->updateItem($project, (int) $request->input('version'), $item, $request->validated(), $actor);

            return 'Elemento actualizado.';
        });
    }

    public function move(MoveScopeItemRequest $request, Project $project, string $item): RedirectResponse
    {
        return $this->attempt($request, $project, 'scope.index', function ($actor) use ($request, $project, $item): string {
            $version = (int) $request->input('version');

            if ($request->filled('direction')) {
                $this->scope->shiftItem($project, $version, $item, (string) $request->input('direction'), $actor);

                return $request->input('direction') === 'up' ? 'El elemento subió una posición.' : 'El elemento bajó una posición.';
            }

            $parent = (string) $request->input('parent_id');
            $this->scope->moveItem($project, $version, $item, $parent === 'root' ? null : $parent, $actor);

            return 'Elemento movido.';
        });
    }

    public function destroy(Request $request, Project $project, string $item): RedirectResponse
    {
        Gate::authorize('editBaselines', [ProjectPlan::class, $project]);

        return $this->attempt($request, $project, 'scope.index', function ($actor) use ($request, $project, $item): string {
            $this->scope->deleteItem($project, (int) $request->input('version'), $item, $actor);

            return 'Elemento eliminado del alcance.';
        });
    }
}
