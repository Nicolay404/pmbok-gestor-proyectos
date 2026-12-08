<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Exceptions\Execution\ExecutionLimitReached;
use App\Exceptions\Execution\InvalidTaskLink;
use App\Exceptions\Execution\MemberNotAssignable;
use App\Exceptions\Execution\TaskInUse;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\Incident;
use App\Models\Project;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Execution\KanbanBoard;
use App\Services\Execution\TaskRules;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Tareas del proyecto en Ejecución (historia 1, research R2 y R3): altas, cambios, movimientos y eliminaciones con
 * auditoría. Son registros de última escritura y llaman a la sincronización de los entregables después de cada cambio.
 */
class TaskService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly DeliveryService $deliveries,
        private readonly ExecutionDeliverableSync $sync,
        private readonly PlanningService $planning,
        private readonly TeamService $team,
    ) {}

    /**
     * Tareas del proyecto por fecha de inicio prevista y nombre.
     *
     * @return Collection<int, Task>
     */
    public function forProject(Project $project): Collection
    {
        return Task::query()->where('project_id', $project->getProjectId())->orderBy('planned_start')->orderBy('name')->get()->values();
    }

    /**
     * Datos del tablero: columnas, avisos y marcas, más las tareas, los miembros activos y el plan.
     *
     * @return array<string, mixed>
     */
    public function board(Project $project): array
    {
        $plan = $this->planning->forProject($project);
        $members = $this->team->activeFor($project);
        $tasks = $this->forProject($project);

        $rows = $tasks->map(fn (Task $task): array => [
            'id' => (string) $task->getKey(),
            'status' => $task->status->value,
            'activity_id' => $task->activity_id,
            'backlog_item_id' => $task->backlog_item_id,
            'assignee' => $task->assignee,
            'task' => $task,
        ])->all();

        $board = KanbanBoard::build(
            $plan !== null ? $plan->scope_items : [],
            $plan !== null ? $plan->activities : [],
            $rows,
            $members->map(fn (TeamMember $member): string => (string) $member->getKey())->all(),
        );

        return $board + ['tasks' => $tasks, 'members' => $members, 'plan' => $plan];
    }

    /**
     * @param  array<string, mixed>  $data  `name`, `description`, `assignee_id`, `planned_start`, `planned_end`, `activity_id` y `backlog_item_id`.
     *
     * @throws ProjectNotActive
     * @throws ExecutionLimitReached
     * @throws MemberNotAssignable
     * @throws InvalidTaskLink
     */
    public function create(Project $project, array $data, User $actor): Task
    {
        $this->ensureActive($project);

        if (Task::query()->where('project_id', $project->getProjectId())->count() >= (int) config('execution.limits.tasks')) {
            throw new ExecutionLimitReached('Se alcanzó el máximo de tareas del proyecto.');
        }

        $attributes = $this->attributes($project, $data);
        $deliveryId = $this->deliveries->scopeItemFor($project, $attributes['activity_id'], $attributes['backlog_item_id']);
        $this->deliveries->assertEditable($project, $deliveryId, 'Ese entregable ya fue aceptado por el cliente: no se pueden añadir tareas.');

        $task = Task::query()->create($attributes + [
            'project_id' => $project->getProjectId(),
            'status' => TaskStatus::Todo->value,
            'progress' => 0,
            'actual_start' => null,
            'actual_end' => null,
            'created_by' => (string) $actor->getKey(),
            'updated_by' => (string) $actor->getKey(),
        ]);

        $this->deliveries->taskChanged($project, [$deliveryId], "Se añadió la tarea «{$task->name}».", $actor);
        $this->audit->record('task.created', 'task', (string) $task->getKey(), null, $this->auditView($task), $actor);
        $this->sync->sync($project, $actor);

        return $task;
    }

    /**
     * Edita los datos de la tarea. Con `status` o `progress` aplica las reglas de avance y de fechas reales.
     *
     * @param  array<string, mixed>  $data  Los de `create()` y, opcionales, `status` y `progress`.
     */
    public function update(Task $task, array $data, User $actor): Task
    {
        $project = $this->projectOf($task);
        $before = $this->auditView($task);

        $status = isset($data['status']) && $data['status'] !== '' ? TaskStatus::from((string) $data['status']) : $task->status;
        $progress = isset($data['progress']) && $data['progress'] !== '' ? (int) $data['progress'] : null;

        $attributes = $this->attributes($project, $data);
        $oldId = $this->deliveries->scopeItemFor($project, $task->activity_id, $task->backlog_item_id);
        $newId = $this->deliveries->scopeItemFor($project, $attributes['activity_id'], $attributes['backlog_item_id']);
        $affects = $status !== $task->status || $oldId !== $newId;

        if ($affects) {
            $this->deliveries->assertEditable($project, $oldId);
            $this->deliveries->assertEditable($project, $newId);
        }

        $task->fill($attributes + $this->progressFields($task, $status, $progress) + ['updated_by' => (string) $actor->getKey()])->save();

        if ($affects) {
            $this->deliveries->taskChanged($project, [$oldId, $newId], "Cambió la tarea «{$task->name}».", $actor);
        }

        $this->audit->record('task.updated', 'task', (string) $task->getKey(), $before, $this->auditView($task), $actor);
        $this->sync->sync($project, $actor);

        return $task;
    }

    /**
     * Mueve la tarea a otra columna con las reglas de avance y de fechas reales (FR-002 a FR-004).
     */
    public function move(Task $task, TaskStatus $status, ?int $progress, User $actor): Task
    {
        $project = $this->projectOf($task);
        $before = $this->auditView($task);

        $deliveryId = $this->deliveries->scopeItemFor($project, $task->activity_id, $task->backlog_item_id);
        $this->deliveries->assertEditable($project, $deliveryId);

        $moved = $status !== $task->status;
        $task->fill($this->progressFields($task, $status, $progress) + ['updated_by' => (string) $actor->getKey()])->save();

        if ($moved) {
            $this->deliveries->taskChanged($project, [$deliveryId], "Se movió la tarea «{$task->name}» a «{$task->status->label()}».", $actor);
        }

        $this->audit->record('task.moved', 'task', (string) $task->getKey(), $before, $this->auditView($task), $actor);
        $this->sync->sync($project, $actor);

        return $task;
    }

    /**
     * @throws TaskInUse si la tarea tiene registros de trabajo (FR-007).
     */
    public function delete(Task $task, User $actor): void
    {
        $project = $this->projectOf($task);
        $id = (string) $task->getKey();

        if (
            WorkLog::query()->where('project_id', $project->getProjectId())->where('task_id', $id)->exists()
            || Incident::query()->where('project_id', $project->getProjectId())->where('task_id', $id)->exists()
        ) {
            throw new TaskInUse;
        }

        $deliveryId = $this->deliveries->scopeItemFor($project, $task->activity_id, $task->backlog_item_id);
        $this->deliveries->assertEditable($project, $deliveryId);

        $before = $this->auditView($task);
        $task->delete();
        $this->deliveries->taskChanged($project, [$deliveryId], "Se eliminó la tarea «{$task->name}».", $actor);

        $this->audit->record('task.deleted', 'task', $id, $before, null, $actor);
        $this->sync->sync($project, $actor);
    }

    /**
     * Estado, avance y fechas reales resultantes. Pasar a un estado igual de "Por hacer" o de "Hecha" no las modifica.
     *
     * @return array<string, mixed>
     */
    private function progressFields(Task $task, TaskStatus $status, ?int $progress): array
    {
        if ($status === $task->status && in_array($status, [TaskStatus::Todo, TaskStatus::Done], true)) {
            return [];
        }

        $result = TaskRules::transition([
            'status' => $task->status,
            'progress' => $task->progress,
            'actual_start' => $task->actual_start,
            'actual_end' => $task->actual_end,
        ], $status, $progress, Carbon::today());

        return [
            'status' => $result['status'],
            'progress' => $result['progress'],
            'actual_start' => $result['actual_start'],
            'actual_end' => $result['actual_end'],
        ];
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
        [$activityId, $backlogId] = $this->link($project, $data);

        return [
            'name' => trim((string) $data['name']),
            'description' => $description === '' ? null : $description,
            'assignee' => $this->assignee($project, (string) ($data['assignee_id'] ?? '')),
            'planned_start' => Carbon::parse((string) $data['planned_start'])->startOfDay(),
            'planned_end' => Carbon::parse((string) $data['planned_end'])->startOfDay(),
            'activity_id' => $activityId,
            'backlog_item_id' => $backlogId,
        ];
    }

    /**
     * @return array{type: string, id: string, name: string}
     *
     * @throws MemberNotAssignable
     */
    private function assignee(Project $project, string $memberId): array
    {
        $member = $this->team->activeFor($project)->first(fn (TeamMember $item): bool => (string) $item->getKey() === $memberId);

        if ($member === null) {
            throw new MemberNotAssignable;
        }

        return ['type' => 'team_member', 'id' => (string) $member->getKey(), 'name' => $member->name];
    }

    /**
     * Valida el vínculo contra el plan: excluyente, existente y sin hitos (research R2).
     *
     * @param  array<string, mixed>  $data
     * @return array{0: string|null, 1: string|null}
     *
     * @throws InvalidTaskLink
     */
    private function link(Project $project, array $data): array
    {
        $activityId = isset($data['activity_id']) && $data['activity_id'] !== '' ? (string) $data['activity_id'] : null;
        $backlogId = isset($data['backlog_item_id']) && $data['backlog_item_id'] !== '' ? (string) $data['backlog_item_id'] : null;

        if ($activityId === null && $backlogId === null) {
            return [null, null];
        }

        $plan = $this->planning->forProject($project);

        if (($activityId !== null && $backlogId !== null) || $plan === null) {
            throw new InvalidTaskLink;
        }

        if ($activityId !== null) {
            $activity = collect($plan->activities)->first(fn (array $row): bool => (string) $row['id'] === $activityId);

            if ($activity === null || ($activity['is_milestone'] ?? false)) {
                throw new InvalidTaskLink;
            }
        }

        if ($backlogId !== null) {
            $item = collect($plan->scope_items)->first(fn (array $row): bool => (string) $row['id'] === $backlogId);

            if ($item === null || $item['kind'] !== 'backlog') {
                throw new InvalidTaskLink;
            }
        }

        return [$activityId, $backlogId];
    }

    private function projectOf(Task $task): Project
    {
        $project = $task->project;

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
    private function auditView(Task $task): array
    {
        return [
            'project_id' => $task->project_id,
            'name' => $task->name,
            'description' => $task->description,
            'status' => $task->status->value,
            'progress' => $task->progress,
            'assignee_id' => $task->assignee['id'] ?? null,
            'assignee_name' => $task->assignee['name'] ?? null,
            'planned_start' => $task->planned_start->toDateString(),
            'planned_end' => $task->planned_end->toDateString(),
            'actual_start' => $task->actual_start?->toDateString(),
            'actual_end' => $task->actual_end?->toDateString(),
            'activity_id' => $task->activity_id,
            'backlog_item_id' => $task->backlog_item_id,
        ];
    }
}
