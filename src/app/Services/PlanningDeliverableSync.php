<?php

namespace App\Services;

use App\Data\Evidence;
use App\Enums\Phase;
use App\Models\Communication;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\QualityCriterion;
use App\Models\RaciAssignment;
use App\Models\Risk;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\Planning\RaciMatrix;

/**
 * Deriva el estado de los entregables de Planificación de sus artefactos y escribe solo lo que cambia (research R5,
 * mismo patrón que `InitiationDeliverableSync` de la spec 004). Solo actúa con el proyecto Activo y en Planificación.
 */
class PlanningDeliverableSync
{
    public const string DEVELOPMENT_APPROACH = 'development_approach';

    public const string SCOPE_WBS = 'scope_wbs';

    public const string SCHEDULE = 'schedule';

    public const string COST_BASELINE = 'cost_baseline';

    public const string RACI_MATRIX = 'raci_matrix';

    public const string RISK_REGISTER = 'risk_register';

    public const string COMMUNICATIONS_PLAN = 'communications_plan';

    public const string QUALITY_CRITERIA = 'quality_criteria';

    public function __construct(
        private readonly DeliverableService $deliverables,
    ) {}

    public function sync(Project $project, User $actor): void
    {
        if ($project->current_phase !== Phase::Planning || ! $project->status->allowsWork()) {
            return;
        }

        $plan = ProjectPlan::query()->where('project_id', $project->getProjectId())->first();
        $base = url('/proyectos/'.$project->getProjectId().'/planificacion');

        $desired = [
            self::DEVELOPMENT_APPROACH => [$this->hasApproach($plan), $base],
            self::SCOPE_WBS => [$this->hasScope($plan), $base.'/alcance'],
            self::SCHEDULE => [$this->hasSchedule($plan), $base.'/cronograma'],
            self::COST_BASELINE => [$this->hasBudget($plan), $base.'/presupuesto'],
            self::RACI_MATRIX => [$this->hasRaci($project, $plan), $base.'/raci'],
            self::RISK_REGISTER => [Risk::query()->where('project_id', $project->getProjectId())->exists(), $base.'/riesgos'],
            self::COMMUNICATIONS_PLAN => [Communication::query()->where('project_id', $project->getProjectId())->exists(), $base.'/comunicaciones'],
            self::QUALITY_CRITERIA => [QualityCriterion::query()->where('project_id', $project->getProjectId())->exists(), $base.'/calidad'],
        ];

        foreach ($desired as $key => [$completed, $url]) {
            $project = $this->apply($project, $key, $completed, $url, $actor);
        }
    }

    private function hasApproach(?ProjectPlan $plan): bool
    {
        return $plan?->approach !== null;
    }

    /**
     * Declaración de alcance con lo que incluye y al menos un paquete de trabajo o elemento de backlog.
     */
    private function hasScope(?ProjectPlan $plan): bool
    {
        if ($plan === null) {
            return false;
        }

        $included = trim((string) ($plan->scope_statement['included'] ?? ''));

        return $included !== '' && count($plan->scope_items) > 0;
    }

    /**
     * Al menos una actividad y un hito.
     */
    private function hasSchedule(?ProjectPlan $plan): bool
    {
        if ($plan === null) {
            return false;
        }

        $milestones = count(array_filter($plan->activities, static fn (array $row): bool => (bool) ($row['is_milestone'] ?? false)));

        return $milestones >= 1 && count($plan->activities) - $milestones >= 1;
    }

    /**
     * Al menos un miembro, una fila y ninguna fila incompleta (research R5).
     */
    private function hasRaci(Project $project, ?ProjectPlan $plan): bool
    {
        if ($plan === null) {
            return false;
        }

        $members = TeamMember::query()->where('project_id', $project->getProjectId())->get()
            ->map(fn (TeamMember $member): array => ['id' => (string) $member->getKey(), 'name' => $member->name, 'left_on' => $member->left_on])
            ->all();
        $cells = RaciMatrix::cellsFrom(RaciAssignment::query()->where('project_id', $project->getProjectId())->get());

        return RaciMatrix::build(RaciMatrix::rowsFor($plan->scope_items), $members, $cells)['complete'];
    }

    private function hasBudget(?ProjectPlan $plan): bool
    {
        return $plan !== null && count($plan->budget_lines) > 0;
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
