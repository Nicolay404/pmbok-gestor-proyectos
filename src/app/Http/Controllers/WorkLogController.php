<?php

namespace App\Http\Controllers;

use App\Enums\Phase;
use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\StoreWorkLogRequest;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\Task;
use App\Models\WorkLog;
use App\Services\ExecutionProgress;
use App\Services\TaskService;
use App\Services\TeamService;
use App\Services\WorkLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Registros de horas y costos reales de las tareas (historia 2).
 */
class WorkLogController extends Controller
{
    use HandlesPlanningActions;

    public function __construct(
        private readonly WorkLogService $logs,
        private readonly TaskService $tasks,
        private readonly TeamService $team,
        private readonly ExecutionProgress $progress,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $tasks = $this->tasks->forProject($project)->keyBy(fn (Task $task): string => (string) $task->getKey());
        $filter = (string) $request->query('tarea', '');
        $filter = $tasks->has($filter) ? $filter : '';
        $logs = $this->logs->forProject($project, $filter);
        $editing = $logs->first(fn (WorkLog $log): bool => (string) $log->getKey() === (string) $request->query('registro', ''));
        $newTask = $tasks->get((string) $request->query('nuevo', ''));

        return view('projects.execution.work-logs', [
            'project' => $project,
            'editable' => $request->user()?->can('manage', [Task::class, $project]) ?? false,
            'beforeExecution' => $project->current_phase->isBefore(Phase::Execution),
            'statuses' => ProjectStatusSetting::catalog(),
            'tasks' => $tasks,
            'logs' => $logs,
            'filter' => $filter,
            'editing' => $editing,
            'newTask' => $newTask,
            'members' => $this->team->forProject($project, true),
            'progress' => $this->progress->forProject($project),
        ]);
    }

    public function store(StoreWorkLogRequest $request, Project $project, Task $task): RedirectResponse
    {
        return $this->attempt($request, $project, 'worklogs.index', function ($actor) use ($request, $project, $task): string {
            $this->logs->create($project, $task, $request->validated(), $actor);

            return "Registro de trabajo guardado en «{$task->name}».";
        });
    }

    public function update(StoreWorkLogRequest $request, Project $project, WorkLog $log): RedirectResponse
    {
        return $this->attempt($request, $project, 'worklogs.index', function ($actor) use ($request, $log): string {
            $this->logs->update($log, $request->validated(), $actor);

            return 'Registro de trabajo actualizado.';
        });
    }

    public function destroy(Request $request, Project $project, WorkLog $log): RedirectResponse
    {
        Gate::authorize('manage', [Task::class, $project]);

        return $this->attempt($request, $project, 'worklogs.index', function ($actor) use ($log): string {
            $this->logs->delete($log, $actor);

            return 'Registro de trabajo eliminado.';
        });
    }
}
