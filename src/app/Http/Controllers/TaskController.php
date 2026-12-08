<?php

namespace App\Http\Controllers;

use App\Enums\Phase;
use App\Enums\TaskStatus;
use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\MoveTaskRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\ProjectStatusSetting;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Tablero Kanban de tareas del proyecto (historia 1).
 */
class TaskController extends Controller
{
    use HandlesPlanningActions;

    public function __construct(
        private readonly TaskService $tasks,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $board = $this->tasks->board($project);
        /** @var ProjectPlan|null $plan */
        $plan = $board['plan'];
        $activities = $plan !== null ? $plan->activities : [];
        $scopeItems = $plan !== null ? $plan->scope_items : [];

        return view('projects.execution.board', $board + [
            'project' => $project,
            'editable' => $request->user()?->can('manage', [Task::class, $project]) ?? false,
            'beforeExecution' => $project->current_phase->isBefore(Phase::Execution),
            'editing' => $board['tasks']->first(fn (Task $task): bool => (string) $task->getKey() === (string) $request->query('tarea', '')),
            'prefill' => $this->prefill((string) $request->query('crear', ''), $board),
            'activityOptions' => collect($activities)->reject(fn (array $row): bool => (bool) ($row['is_milestone'] ?? false))->values()->all(),
            'backlogOptions' => collect($scopeItems)->where('kind', 'backlog')->values()->all(),
            'statuses' => ProjectStatusSetting::catalog(),
            'columnLabels' => collect(TaskStatus::cases())->mapWithKeys(fn (TaskStatus $status): array => [$status->value => $status->label()])->all(),
        ]);
    }

    public function store(StoreTaskRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($request, $project, 'tasks.index', function ($actor) use ($request, $project): string {
            $task = $this->tasks->create($project, $request->validated(), $actor);

            return "Tarea «{$task->name}» creada.";
        });
    }

    public function update(StoreTaskRequest $request, Project $project, Task $task): RedirectResponse
    {
        return $this->attempt($request, $project, 'tasks.index', function ($actor) use ($request, $task): string {
            $this->tasks->update($task, $request->validated(), $actor);

            return "Tarea «{$task->name}» actualizada.";
        });
    }

    public function move(MoveTaskRequest $request, Project $project, Task $task): RedirectResponse
    {
        return $this->attempt($request, $project, 'tasks.index', function ($actor) use ($request, $task): string {
            $progress = $request->filled('progress') ? (int) $request->input('progress') : null;
            $this->tasks->move($task, TaskStatus::from((string) $request->input('status')), $progress, $actor);

            return "«{$task->name}» pasó a «{$task->status->label()}».";
        });
    }

    public function destroy(Request $request, Project $project, Task $task): RedirectResponse
    {
        Gate::authorize('manage', [Task::class, $project]);

        return $this->attempt($request, $project, 'tasks.index', function ($actor) use ($task): string {
            $this->tasks->delete($task, $actor);

            return 'Tarea eliminada.';
        });
    }

    /**
     * Datos propuestos para el alta desde una actividad o un elemento del backlog (`?crear=actividad:{id}` o `backlog:{id}`).
     *
     * @param  array<string, mixed>  $board
     * @return array{name: string, planned_start: string, planned_end: string, activity_id: string|null, backlog_item_id: string|null}|null
     */
    private function prefill(string $target, array $board): ?array
    {
        [$kind, $id] = array_pad(explode(':', $target, 2), 2, '');
        /** @var ProjectPlan|null $plan */
        $plan = $board['plan'];

        if ($plan === null || $id === '') {
            return null;
        }

        if ($kind === 'actividad') {
            $activity = collect($plan->activities)->first(fn (array $row): bool => (string) $row['id'] === $id && ! ($row['is_milestone'] ?? false));

            return $activity === null ? null : [
                'name' => (string) $activity['name'],
                'planned_start' => $activity['start']->toDateString(),
                'planned_end' => $activity['end']->toDateString(),
                'activity_id' => $id,
                'backlog_item_id' => null,
            ];
        }

        $item = $kind === 'backlog'
            ? collect($plan->scope_items)->first(fn (array $row): bool => (string) $row['id'] === $id && $row['kind'] === 'backlog')
            : null;

        return $item === null ? null : [
            'name' => (string) $item['name'],
            'planned_start' => now()->toDateString(),
            'planned_end' => now()->addDays(5)->toDateString(),
            'activity_id' => null,
            'backlog_item_id' => $id,
        ];
    }
}
