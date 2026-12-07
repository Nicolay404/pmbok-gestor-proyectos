<?php

namespace App\Services;

use App\Data\Evidence;
use App\Enums\CharterStatus;
use App\Enums\Phase;
use App\Enums\StakeholderStatus;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;

/**
 * Deriva el estado de los entregables de Inicio de sus artefactos y escribe solo lo que cambia (research R3).
 * Se llama después de cada escritura de interesados o del acta; si una escritura falla a medias,
 * la siguiente llamada lo corrige. Solo actúa con el proyecto Activo y en Inicio (FR-006, FR-012).
 */
class InitiationDeliverableSync
{
    public const string STAKEHOLDER_REGISTER = 'stakeholder_register';

    public const string PROJECT_CHARTER = 'project_charter';

    public const string SPONSOR_APPROVAL = 'sponsor_approval';

    public function __construct(
        private readonly DeliverableService $deliverables,
    ) {}

    public function sync(Project $project, User $actor): void
    {
        if ($project->current_phase !== Phase::Initiation || ! $project->status->allowsWork()) {
            return;
        }

        $projectId = $project->getProjectId();
        $hasActiveStakeholders = Stakeholder::query()
            ->where('project_id', $projectId)
            ->where('status', StakeholderStatus::Active->value)
            ->exists();
        $charterApproved = ProjectCharter::query()
            ->where('project_id', $projectId)
            ->where('status', CharterStatus::Approved->value)
            ->exists();

        $registerUrl = url('/proyectos/'.$projectId.'/interesados');
        $charterUrl = url('/proyectos/'.$projectId.'/acta');

        $desired = [
            self::STAKEHOLDER_REGISTER => [$hasActiveStakeholders, $registerUrl],
            self::PROJECT_CHARTER => [$charterApproved, $charterUrl],
            self::SPONSOR_APPROVAL => [$charterApproved, $charterUrl],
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
        foreach ($project->deliverablesFor($project->current_phase) as $item) {
            if (($item['key'] ?? null) === $key) {
                return (string) ($item['status'] ?? 'pending');
            }
        }

        return null;
    }
}
