<?php

namespace App\Services;

use App\Data\CharterData;
use App\Data\ProjectScorecard;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\ProjectStatusSetting;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Construye el CMI básico de un proyecto reutilizando los servicios existentes del motor de fases y del acta.
 */
class ProjectScorecardService
{
    public function __construct(
        private readonly ProjectHealthEvaluator $healthEvaluator,
        private readonly PhaseEngine $phaseEngine,
        private readonly ProjectCharterService $charterService,
    ) {}

    public function forProject(
        Project $project,
        ?User $manager = null,
        ?ProjectStatusSetting $statusSetting = null,
        ?CarbonInterface $asOf = null,
        ?ProjectCharter $preloadedCharter = null,
        bool $loadCharter = true,
    ): ProjectScorecard {
        $resolvedManager = $manager ?? $project->manager;
        $resolvedStatus = $statusSetting ?? $this->resolveStatusSetting($project);
        $phase = $project->current_phase;

        $evaluation = $this->healthEvaluator->evaluate($project, $resolvedManager, $asOf);

        $phaseDeliverables = $project->deliverablesFor($phase);
        $mandatory = $project->mandatoryFor($phase);
        $missingMandatory = $project->missingMandatory($phase);

        $mandatoryTotal = count($mandatory);
        $mandatoryPending = count($missingMandatory);
        $mandatoryCompleted = $mandatoryTotal - $mandatoryPending;
        $mandatoryCompletionPercent = $mandatoryTotal > 0
            ? round(($mandatoryCompleted / $mandatoryTotal) * 100, 1)
            : 100.0;

        $optional = array_values(array_filter(
            $phaseDeliverables,
            static fn (array $item): bool => ($item['mandatory'] ?? false) !== true,
        ));
        $optionalTotal = count($optional);
        $optionalPending = count(array_filter(
            $optional,
            static fn (array $item): bool => ($item['status'] ?? 'pending') === 'pending',
        ));
        $optionalCompleted = $optionalTotal - $optionalPending;

        $allDeliverables = $project->deliverables ?? [];
        $projectTotal = count($allDeliverables);
        $projectCompleted = count(array_filter(
            $allDeliverables,
            static fn (array $item): bool => ($item['status'] ?? 'pending') === 'completed',
        ));
        $projectPending = $projectTotal - $projectCompleted;

        $pendingDeliverables = array_values(array_filter(
            $phaseDeliverables,
            static fn (array $item): bool => ($item['status'] ?? 'pending') === 'pending',
        ));
        usort(
            $pendingDeliverables,
            static fn (array $a, array $b): int => [(($b['mandatory'] ?? false) === true ? 1 : 0), -((int) ($a['order'] ?? 0))]
                <=> [(($a['mandatory'] ?? false) === true ? 1 : 0), -((int) ($b['order'] ?? 0))],
        );

        $charter = $preloadedCharter ?? ($loadCharter ? $this->charterService->forProject($project) : null);

        return new ProjectScorecard(
            project: $project,
            manager: $resolvedManager,
            statusSetting: $resolvedStatus,
            currentPhase: $phase,
            lifecycleProgressPercent: $this->lifecycleProgress($project),
            enteredCurrentPhaseAt: $evaluation['entered_at'],
            daysInCurrentPhase: $evaluation['days'],
            mandatoryTotal: $mandatoryTotal,
            mandatoryCompleted: $mandatoryCompleted,
            mandatoryPending: $mandatoryPending,
            mandatoryCompletionPercent: $mandatoryCompletionPercent,
            optionalTotal: $optionalTotal,
            optionalCompleted: $optionalCompleted,
            optionalPending: $optionalPending,
            projectDeliverablesTotal: $projectTotal,
            projectDeliverablesCompleted: $projectCompleted,
            projectDeliverablesPending: $projectPending,
            pendingDeliverables: $pendingDeliverables,
            canAdvance: $this->phaseEngine->canAdvance($project),
            health: $evaluation['health'],
            alerts: $evaluation['alerts'],
            charterSummary: $this->summarizeCharter($charter),
        );
    }

    private function lifecycleProgress(Project $project): int
    {
        $totalPhases = count(Phase::ordered());

        if ($project->status === ProjectStatus::Closed) {
            return 100;
        }

        $completedPhases = max(0, $project->current_phase->order() - 1);

        return (int) round(($completedPhases / $totalPhases) * 100);
    }

    private function resolveStatusSetting(Project $project): ProjectStatusSetting
    {
        $catalog = ProjectStatusSetting::catalog();

        return $catalog[$project->status->value] ?? ProjectStatusSetting::defaultFor($project->status);
    }

    /**
     * @return array{status_label: string, sponsor_name: string|null, budget_formatted: string|null}|null
     */
    private function summarizeCharter(?ProjectCharter $charter): ?array
    {
        if ($charter === null) {
            return null;
        }

        return [
            'status_label' => $charter->status->label(),
            'sponsor_name' => $charter->sponsor?->name,
            'budget_formatted' => $charter->preliminary_budget_cents !== null
                ? CharterData::formatBudget($charter->preliminary_budget_cents)
                : null,
        ];
    }
}
