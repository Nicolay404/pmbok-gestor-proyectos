<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\StoreActivityRequest;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\ProjectStatusSetting;
use App\Services\Planning\GanttBuilder;
use App\Services\Planning\ScheduleRules;
use App\Services\Planning\ScopeTree;
use App\Services\PlanningService;
use App\Services\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Cronograma del proyecto con su Gantt de consulta y la tabla equivalente (historia 3).
 */
class ScheduleController extends Controller
{
    use HandlesPlanningActions;

    public function __construct(
        private readonly PlanningService $planning,
        private readonly ScheduleService $schedule,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $plan = $this->planning->forProject($project);
        $rows = $plan !== null ? $plan->activityRows() : [];
        $view = $request->query('vista') === 'tabla' ? 'tabla' : 'gantt';
        $items = $plan !== null ? $plan->scope_items : [];
        $editingId = (string) $request->query('actividad', '');

        return view('projects.planning.schedule.index', [
            'project' => $project,
            'plan' => $plan,
            'rows' => $rows,
            'view' => $view,
            'gantt' => $view === 'gantt' ? GanttBuilder::build($rows) : null,
            'warnings' => $this->warningsByActivity($project, $rows),
            'scopeLabels' => $this->scopeLabels($items),
            'scopeOptions' => $this->scopeLabels($items),
            'editing' => collect($rows)->firstWhere('id', $editingId),
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }

    public function store(StoreActivityRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($request, $project, 'schedule.index', function ($actor) use ($request, $project): string {
            $this->schedule->addActivity($project, (int) $request->input('version'), $request->validated() + ['predecessor_ids' => []], $actor);

            return $request->boolean('is_milestone') ? 'Hito añadido al cronograma.' : 'Actividad añadida al cronograma.';
        });
    }

    public function update(StoreActivityRequest $request, Project $project, string $activity): RedirectResponse
    {
        return $this->attempt($request, $project, 'schedule.index', function ($actor) use ($request, $project, $activity): string {
            $this->schedule->updateActivity($project, (int) $request->input('version'), $activity, $request->validated() + ['predecessor_ids' => []], $actor);

            return 'Actividad actualizada.';
        });
    }

    public function destroy(Request $request, Project $project, string $activity): RedirectResponse
    {
        Gate::authorize('editBaselines', [ProjectPlan::class, $project]);

        return $this->attempt($request, $project, 'schedule.index', function ($actor) use ($request, $project, $activity): string {
            $this->schedule->deleteActivity($project, (int) $request->input('version'), $activity, $actor);

            return 'Actividad eliminada del cronograma.';
        });
    }

    /**
     * Avisos del cronograma agrupados por actividad.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, list<string>>
     */
    private function warningsByActivity(Project $project, array $rows): array
    {
        $grouped = [];

        foreach (ScheduleRules::warnings($rows, $project->planned_start, $project->planned_end) as $warning) {
            $grouped[$warning['activity_id']][] = $warning['message'];
        }

        return $grouped;
    }

    /**
     * Etiqueta de cada elemento de alcance: código de la EDT o posición en el backlog, y nombre.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array<string, string>
     */
    private function scopeLabels(array $items): array
    {
        $labels = [];

        foreach (ScopeTree::outline($items) as $row) {
            $labels[$row['id']] = $row['code'].' '.$row['item']['name'];
        }

        foreach (ScopeTree::backlog($items) as $index => $item) {
            $labels[(string) $item['id']] = '#'.($index + 1).' '.$item['name'];
        }

        return $labels;
    }
}
