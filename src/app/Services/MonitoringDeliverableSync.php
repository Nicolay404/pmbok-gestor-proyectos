<?php

namespace App\Services;

use App\Data\Evidence;
use App\Enums\ChangeRequestStatus;
use App\Enums\Phase;
use App\Models\ChangeDeclaration;
use App\Models\ChangeRequest;
use App\Models\EvmSnapshot;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\Risk;
use App\Models\User;

/**
 * Sincroniza de forma idempotente los tres entregables obligatorios de la fase de Seguimiento y control
 * (spec 008, FR-021, contracts/seguimiento-y-motor.md). Solo actúa con el proyecto Activo en dicha fase.
 */
class MonitoringDeliverableSync
{
    public const string EARNED_VALUE_REPORT = 'earned_value_report';

    public const string CHANGE_LOG = 'change_log';

    public const string RISK_FOLLOWUP = 'risk_followup';

    public function __construct(
        private readonly DeliverableService $deliverables,
    ) {}

    public function sync(Project $project, User $actor): void
    {
        $project = $project->fresh() ?? $project;

        if ($project->current_phase !== Phase::MonitoringControl || ! $project->status->allowsWork()) {
            return;
        }

        $projectId = $project->getProjectId();
        $base = url('/proyectos/'.$projectId.'/seguimiento');

        $desired = [
            self::EARNED_VALUE_REPORT => [EvmSnapshot::query()->where('project_id', $projectId)->exists(), $base.'/valor-ganado'],
            self::CHANGE_LOG => [$this->changeLogComplete($projectId), $base.'/cambios'],
            self::RISK_FOLLOWUP => [$this->riskFollowupComplete($projectId), $base.'/riesgos'],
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
        foreach ($project->deliverablesFor(Phase::MonitoringControl) as $item) {
            if (($item['key'] ?? null) === $key) {
                return (string) ($item['status'] ?? 'pending');
            }
        }

        return null;
    }

    private function changeLogComplete(string $projectId): bool
    {
        $hasPending = ChangeRequest::query()
            ->where('project_id', $projectId)
            ->where('status', ChangeRequestStatus::Pending->value)
            ->exists();

        if ($hasPending) {
            return false;
        }

        $hasDecided = ChangeRequest::query()
            ->where('project_id', $projectId)
            ->whereIn('status', [ChangeRequestStatus::Approved->value, ChangeRequestStatus::Rejected->value])
            ->exists();

        return $hasDecided || ChangeDeclaration::query()->where('project_id', $projectId)->exists();
    }

    private function riskFollowupComplete(string $projectId): bool
    {
        $hasLesson = LessonLearned::query()->where('project_id', $projectId)->exists();
        if (! $hasLesson) {
            return false;
        }

        return Risk::query()
            ->where('project_id', $projectId)
            ->whereNotNull('last_reviewed_at')
            ->exists();
    }
}
