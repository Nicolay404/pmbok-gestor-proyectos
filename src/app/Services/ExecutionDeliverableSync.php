<?php

namespace App\Services;

use App\Data\Evidence;
use App\Enums\Phase;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkLog;

/**
 * Deriva el estado de los entregables de Ejecución de sus artefactos y escribe solo lo que cambia (research R7, mismo
 * patrón que `PlanningDeliverableSync`). Solo actúa con el proyecto Activo y en la fase de Ejecución: en Seguimiento
 * y control los entregables de Ejecución ya forman parte de una fase superada y conservan su estado (FR-018).
 */
class ExecutionDeliverableSync
{
    public const string TASK_BOARD = 'task_board';

    public const string ACTUALS_LOG = 'actuals_log';

    public function __construct(
        private readonly DeliverableService $deliverables,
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
}
