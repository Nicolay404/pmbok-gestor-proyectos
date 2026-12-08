<?php

namespace App\Services;

use App\Data\Evidence;
use App\Enums\DeliveryStatus;
use App\Enums\IncidentStatus;
use App\Enums\Phase;
use App\Models\DeliveryItem;
use App\Models\Incident;
use App\Models\IncidentDeclaration;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Execution\DeliveryItems;

/**
 * Deriva el estado de los entregables de Ejecución de sus artefactos y escribe solo lo que cambia (research R7, mismo
 * patrón que `PlanningDeliverableSync`). Solo actúa con el proyecto Activo y en la fase de Ejecución: en Seguimiento
 * y control los entregables de Ejecución ya forman parte de una fase superada y conservan su estado (FR-018).
 */
class ExecutionDeliverableSync
{
    public const string TASK_BOARD = 'task_board';

    public const string ACTUALS_LOG = 'actuals_log';

    public const string ISSUE_LOG = 'issue_log';

    public const string CLIENT_ACCEPTANCE = 'client_acceptance';

    public function __construct(
        private readonly DeliverableService $deliverables,
        private readonly PlanningService $planning,
    ) {}

    public function sync(Project $project, User $actor): void
    {
        if ($project->current_phase !== Phase::Execution || ! $project->status->allowsWork()) {
            return;
        }

        $projectId = $project->getProjectId();
        $base = url('/proyectos/'.$projectId.'/ejecucion');

        $desired = [
            self::TASK_BOARD => [Task::query()->where('project_id', $projectId)->exists(), $base.'/tablero'],
            self::ACTUALS_LOG => [WorkLog::query()->where('project_id', $projectId)->exists(), $base.'/registros'],
            self::ISSUE_LOG => [$this->issuesDone($projectId), $base.'/incidentes'],
            self::CLIENT_ACCEPTANCE => [$this->deliveriesAccepted($project), $base.'/entregas'],
        ];

        foreach ($desired as $key => [$completed, $url]) {
            $project = $this->apply($project, $key, $completed, $url, $actor);
        }
    }

    private function apply(Project $project, string $key, bool $completed, string $url, User $actor): Project
    {
        $current = $this->statusOf($project, $key);

        if ($current === null || $current === ($completed ? 'completed' : 'pending')) {
            return $project;
        }

        $changed = $completed
            ? $this->deliverables->completeByKey($project, $key, Evidence::link($url), $actor)
            : $this->deliverables->reopenByKey($project, $key, $actor);

        return $changed ? ($project->fresh() ?? $project) : $project;
    }

    private function statusOf(Project $project, string $key): ?string
    {
        foreach ($project->deliverablesFor(Phase::Execution) as $item) {
            if (($item['key'] ?? null) === $key) {
                return (string) ($item['status'] ?? 'pending');
            }
        }

        return null;
    }

    /**
     * Sin incidentes sin resolver y, o bien al menos un incidente, o bien la declaración "Sin incidentes por ahora".
     */
    private function issuesDone(string $projectId): bool
    {
        $unresolved = Incident::query()->where('project_id', $projectId)
            ->whereIn('status', [IncidentStatus::Open->value, IncidentStatus::Resolving->value])->exists();

        if ($unresolved) {
            return false;
        }

        return Incident::query()->where('project_id', $projectId)->exists()
            || IncidentDeclaration::query()->where('project_id', $projectId)->exists();
    }

    /**
     * Hay al menos un entregable y todos están aceptados. Un entregable nuevo, o uno rechazado, lo deja pendiente.
     */
    private function deliveriesAccepted(Project $project): bool
    {
        $plan = $this->planning->forProject($project);

        if ($plan === null) {
            return false;
        }

        $tasks = Task::query()->where('project_id', $project->getProjectId())->get()->map(fn (Task $task): array => [
            'id' => (string) $task->getKey(),
            'status' => $task->status->value,
            'activity_id' => $task->activity_id,
            'backlog_item_id' => $task->backlog_item_id,
        ])->all();

        $derived = DeliveryItems::derive($plan->scope_items, $plan->activities, $tasks);

        if ($derived === []) {
            return false;
        }

        $accepted = DeliveryItem::query()->where('project_id', $project->getProjectId())->where('status', DeliveryStatus::Accepted->value)->get()->pluck('scope_item_id')->all();

        return array_diff(array_keys($derived), $accepted) === [];
    }
}
