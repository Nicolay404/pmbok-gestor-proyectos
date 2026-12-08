<?php

namespace App\Http\Controllers;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Enums\Phase;
use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\ChangeIncidentStatusRequest;
use App\Http\Requests\StoreIncidentRequest;
use App\Models\Incident;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\Task;
use App\Services\IncidentService;
use App\Services\TaskService;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Incidentes de la fase de Ejecución y la declaración "Sin incidentes por ahora" (historia 3).
 */
class IncidentController extends Controller
{
    use HandlesPlanningActions;

    public function __construct(
        private readonly IncidentService $incidents,
        private readonly TaskService $tasks,
        private readonly TeamService $team,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $status = IncidentStatus::tryFrom((string) $request->query('estado', ''));
        $priority = IncidentPriority::tryFrom((string) $request->query('prioridad', ''));
        $incidents = $this->incidents->forProject($project, $status, $priority);

        return view('projects.execution.incidents', [
            'project' => $project,
            'editable' => $request->user()?->can('manage', [Task::class, $project]) ?? false,
            'beforeExecution' => $project->current_phase->isBefore(Phase::Execution),
            'statuses' => ProjectStatusSetting::catalog(),
            'incidents' => $incidents,
            'editing' => $incidents->first(fn (Incident $incident): bool => (string) $incident->getKey() === (string) $request->query('incidente', '')),
            'statusFilter' => $status,
            'priorityFilter' => $priority,
            'unresolved' => $this->incidents->unresolvedCount($project),
            'total' => Incident::query()->where('project_id', $project->getProjectId())->count(),
            'declaration' => $this->incidents->declarationFor($project),
            'members' => $this->team->activeFor($project),
            'tasks' => $this->tasks->forProject($project),
        ]);
    }

    public function store(StoreIncidentRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($request, $project, 'incidents.index', function ($actor) use ($request, $project): string {
            $incident = $this->incidents->create($project, $request->validated(), $actor);

            return "Incidente «{$incident->title}» registrado.";
        });
    }

    public function update(StoreIncidentRequest $request, Project $project, Incident $incident): RedirectResponse
    {
        return $this->attempt($request, $project, 'incidents.index', function ($actor) use ($request, $incident): string {
            $this->incidents->update($incident, $request->validated(), $actor);

            return "Incidente «{$incident->title}» actualizado.";
        });
    }

    public function status(ChangeIncidentStatusRequest $request, Project $project, Incident $incident): RedirectResponse
    {
        return $this->attempt($request, $project, 'incidents.index', function ($actor) use ($request, $incident): string {
            $this->incidents->changeStatus($incident, IncidentStatus::from((string) $request->input('status')), $request->input('resolution'), $actor);

            return "«{$incident->title}» pasó a «{$incident->status->label()}».";
        });
    }

    public function destroy(Request $request, Project $project, Incident $incident): RedirectResponse
    {
        Gate::authorize('manage', [Task::class, $project]);

        return $this->attempt($request, $project, 'incidents.index', function ($actor) use ($incident): string {
            $this->incidents->delete($incident, $actor);

            return 'Incidente eliminado.';
        });
    }

    public function none(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('manage', [Task::class, $project]);

        return $this->attempt($request, $project, 'incidents.index', function ($actor) use ($project): string {
            $this->incidents->declareNone($project, $actor);

            return 'Declaraste que por ahora no hay incidentes.';
        });
    }
}
