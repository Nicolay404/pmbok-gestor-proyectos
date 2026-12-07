<?php

namespace App\Data;

use App\Enums\HealthStatus;
use App\Enums\Phase;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Indicadores calculados del CMI básico de un proyecto (specs/005-cmi-basico/data-model.md).
 */
readonly class ProjectScorecard
{
    /**
     * @param  list<array<string, mixed>>  $pendingDeliverables
     * @param  list<HealthAlert>  $alerts
     * @param  array{status_label: string, sponsor_name: string|null, budget_formatted: string|null}|null  $charterSummary
     */
    public function __construct(
        public Project $project,
        public ?User $manager,
        public ProjectStatusSetting $statusSetting,
        public Phase $currentPhase,
        public int $lifecycleProgressPercent,
        public Carbon $enteredCurrentPhaseAt,
        public int $daysInCurrentPhase,
        public int $mandatoryTotal,
        public int $mandatoryCompleted,
        public int $mandatoryPending,
        public float $mandatoryCompletionPercent,
        public int $optionalTotal,
        public int $optionalCompleted,
        public int $optionalPending,
        public int $projectDeliverablesTotal,
        public int $projectDeliverablesCompleted,
        public int $projectDeliverablesPending,
        public array $pendingDeliverables,
        public bool $canAdvance,
        public HealthStatus $health,
        public array $alerts,
        public ?array $charterSummary = null,
    ) {}
}
