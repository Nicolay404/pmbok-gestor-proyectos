<?php

namespace App\Services;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Exceptions\Execution\ExecutionLimitReached;
use App\Exceptions\Execution\InvalidTaskLink;
use App\Exceptions\Execution\MemberNotAssignable;
use App\Exceptions\Execution\OpenIncidentsRemain;
use App\Exceptions\Execution\ResolutionRequired;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\Incident;
use App\Models\IncidentDeclaration;
use App\Models\Project;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Incidentes del proyecto en Ejecución (historia 3, research R8): altas, cambios de estado y la declaración "Sin incidentes
 * por ahora". Son registros de última escritura con auditoría y llaman a la sincronización de los entregables.
 */
class IncidentService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ExecutionDeliverableSync $sync,
        private readonly TeamService $team,
    ) {}

    /**
     * Incidentes del proyecto, de mayor a menor prioridad y, dentro de ella, el más reciente primero. Con filtros opcionales
     * por estado y por prioridad (contrato para las specs 008 y 009).
     *
     * @return Collection<int, Incident>
     */
    public function forProject(Project $project, ?IncidentStatus $status = null, ?IncidentPriority $priority = null): Collection
    {
        $query = Incident::query()->where('project_id', $project->getProjectId());

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        if ($priority !== null) {
            $query->where('priority', $priority->value);
        }

        return $query->get()
            ->sortBy([
                fn (Incident $a, Incident $b): int => $b->priority->rank() <=> $a->priority->rank(),
                fn (Incident $a, Incident $b): int => $b->reported_on->getTimestamp() <=> $a->reported_on->getTimestamp(),
                fn (Incident $a, Incident $b): int => (string) $b->getKey() <=> (string) $a->getKey(),
            ])
            ->values();
    }

    /**
     * Incidentes sin resolver (abiertos o en resolución).
     */
    public function unresolvedCount(Project $project): int
    {
        return Incident::query()->where('project_id', $project->getProjectId())->whereIn('status', [IncidentStatus::Open->value, IncidentStatus::Resolving->value])->count();
    }

    public function declarationFor(Project $project): ?IncidentDeclaration
    {
        return IncidentDeclaration::query()->where('project_id', $project->getProjectId())->first();
    }

    /**
     * @param  array<string, mixed>  $data  `title`, `description`, `priority`, `assignee_id`, `reported_on` y `task_id`.
     *
     * @throws ProjectNotActive
     * @throws ExecutionLimitReached
     * @throws MemberNotAssignable
     * @throws InvalidTaskLink
     */
    public function create(Project $project, array $data, User $actor): Incident
    {
        $this->ensureActive($project);

        if (Incident::query()->where('project_id', $project->getProjectId())->count() >= (int) config('execution.limits.incidents')) {
            throw new ExecutionLimitReached('Se alcanzó el máximo de incidentes del proyecto.');
        }

        $incident = Incident::query()->create($this->attributes($project, $data) + [
            'project_id' => $project->getProjectId(),
            'status' => IncidentStatus::Open->value,
            'resolution' => null,
            'resolved_on' => null,
            'created_by' => (string) $actor->getKey(),
            'updated_by' => (string) $actor->getKey(),
        ]);

        // Un incidente nuevo deja sin efecto la declaración "Sin incidentes por ahora" (FR-012).
        IncidentDeclaration::query()->where('project_id', $project->getProjectId())->delete();

        $this->audit->record('incident.created', 'incident', (string) $incident->getKey(), null, $this->auditView($incident), $actor);
        $this->sync->sync($project, $actor);

        return $incident;
    }

    /**
     * Edita los datos del incidente; el estado se cambia con `changeStatus()`.
     *
     * @param  array<string, mixed>  $data  Los mismos campos que el alta.
     */
    public function update(Incident $incident, array $data, User $actor): Incident
    {
        $project = $this->projectOf($incident);
        $before = $this->auditView($incident);

        $incident->fill($this->attributes($project, $data) + ['updated_by' => (string) $actor->getKey()])->save();

        $this->audit->record('incident.updated', 'incident', (string) $incident->getKey(), $before, $this->auditView($incident), $actor);
        $this->sync->sync($project, $actor);

        return $incident;
    }

    /**
     * Cambia el estado. Resolver exige la resolución y fija la fecha; reabrir borra la fecha de resolución y conserva el
     * valor anterior en la auditoría.
     *
     * @throws ResolutionRequired
     */
    public function changeStatus(Incident $incident, IncidentStatus $status, ?string $resolution, User $actor): Incident
    {
        $project = $this->projectOf($incident);
        $before = $this->auditView($incident);
        $resolution = $resolution === null ? null : trim($resolution);

        if ($status === IncidentStatus::Resolved) {
            if ($resolution === null || $resolution === '') {
                throw new ResolutionRequired;
            }

            $fields = ['status' => $status->value, 'resolution' => $resolution, 'resolved_on' => Carbon::today()];
        } else {
            $fields = ['status' => $status->value, 'resolved_on' => null];
        }

        $incident->fill($fields + ['updated_by' => (string) $actor->getKey()])->save();

        $this->audit->record('incident.status_changed', 'incident', (string) $incident->getKey(), $before, $this->auditView($incident), $actor);
        $this->sync->sync($project, $actor);

        return $incident;
    }

    public function delete(Incident $incident, User $actor): void
    {
        $project = $this->projectOf($incident);
        $id = (string) $incident->getKey();
        $before = $this->auditView($incident);

        $incident->delete();

        $this->audit->record('incident.deleted', 'incident', $id, $before, null, $actor);
        $this->sync->sync($project, $actor);
    }

    /**
     * "Sin incidentes por ahora": solo vale si no hay incidentes sin resolver y deja de valer al registrar uno nuevo.
     * Repetirla no duplica la declaración.
     *
     * @throws ProjectNotActive
     * @throws OpenIncidentsRemain
     */
    public function declareNone(Project $project, User $actor): IncidentDeclaration
    {
        $this->ensureActive($project);

        $open = $this->unresolvedCount($project);

        if ($open > 0) {
            throw new OpenIncidentsRemain($open);
        }

        $declaration = $this->declarationFor($project);

        if ($declaration === null) {
            $declaration = IncidentDeclaration::query()->create([
                'project_id' => $project->getProjectId(),
                'declared_by' => (string) $actor->getKey(),
                'declared_at' => now(),
            ]);

            $this->audit->record('incident.none_declared', 'incident_declaration', (string) $declaration->getKey(), null, ['declared_by' => (string) $actor->getKey()], $actor);
        }

        $this->sync->sync($project, $actor);

        return $declaration;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws MemberNotAssignable
     * @throws InvalidTaskLink
     */
    private function attributes(Project $project, array $data): array
    {
        $description = isset($data['description']) ? trim((string) $data['description']) : '';
        $taskId = isset($data['task_id']) && $data['task_id'] !== '' ? (string) $data['task_id'] : null;

        if ($taskId !== null && Task::query()->where('project_id', $project->getProjectId())->find($taskId) === null) {
            throw new InvalidTaskLink('La tarea afectada debe ser una tarea de este proyecto.');
        }

        $member = $this->team->activeFor($project)->first(fn (TeamMember $item): bool => (string) $item->getKey() === (string) ($data['assignee_id'] ?? ''));

        if ($member === null) {
            throw new MemberNotAssignable;
        }

        return [
            'title' => trim((string) $data['title']),
            'description' => $description === '' ? null : $description,
            'priority' => IncidentPriority::from((string) $data['priority'])->value,
            'assignee' => ['type' => 'team_member', 'id' => (string) $member->getKey(), 'name' => $member->name],
            'reported_on' => Carbon::parse((string) $data['reported_on'])->startOfDay(),
            'task_id' => $taskId,
        ];
    }

    private function projectOf(Incident $incident): Project
    {
        $project = Project::query()->find($incident->project_id);

        if ($project === null) {
            throw new ProjectNotActive;
        }

        $this->ensureActive($project);

        return $project;
    }

    private function ensureActive(Project $project): void
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function auditView(Incident $incident): array
    {
        return [
            'project_id' => $incident->project_id,
            'title' => $incident->title,
            'description' => $incident->description,
            'priority' => $incident->priority->value,
            'status' => $incident->status->value,
            'assignee_id' => $incident->assignee['id'] ?? null,
            'assignee_name' => $incident->assignee['name'] ?? null,
            'reported_on' => $incident->reported_on->toDateString(),
            'resolution' => $incident->resolution,
            'resolved_on' => $incident->resolved_on?->toDateString(),
            'task_id' => $incident->task_id,
        ];
    }
}
