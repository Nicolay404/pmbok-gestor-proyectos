<?php

namespace App\Services;

use App\Data\BalancedScorecardReport;
use App\Data\PortfolioBscReport;
use App\Data\PortfolioRankingRow;
use App\Data\ProjectScorecard;
use App\Enums\BaselineKind;
use App\Models\PlanBaseline;
use App\Models\ProjectCharter;
use App\Models\ProjectPlan;
use App\Models\WorkLog;
use Illuminate\Support\Carbon;

/**
 * Consolida el CMI completo del portafolio (spec 010): ranking compuesto de salud, presupuesto planificado frente a
 * ejecutado e indicadores generales de las cuatro perspectivas, reutilizando `PortfolioScorecardService` (spec 005)
 * y `BalancedScorecardService` (spec 010).
 */
class PortfolioBscService
{
    public function __construct(
        private readonly PortfolioScorecardService $portfolioScorecardService,
        private readonly BalancedScorecardService $balancedScorecardService,
        private readonly EarnedValueService $earnedValueService,
    ) {}

    /**
     * @param  array{salud?: string|null, fase?: string|null, gerente?: string|null, corte?: string|null, orden?: string|null}  $filters
     */
    public function build(array $filters = []): PortfolioBscReport
    {
        $cutOff = ! empty($filters['corte'])
            ? Carbon::parse((string) $filters['corte'])->startOfDay()
            : Carbon::today();
        $sortDirection = ($filters['orden'] ?? 'best_first') === 'critical_first'
            ? 'critical_first'
            : 'best_first';
        $managerFilter = ! empty($filters['gerente']) ? (string) $filters['gerente'] : null;

        $base = $this->portfolioScorecardService->build(
            filters: [
                'salud' => $filters['salud'] ?? null,
                'fase' => $filters['fase'] ?? null,
            ],
            asOf: $cutOff,
        );

        $filteredScorecards = $base->projects;
        if ($managerFilter !== null) {
            $filteredScorecards = array_values(array_filter(
                $filteredScorecards,
                static fn (ProjectScorecard $item): bool => $item->project->getProjectManagerId() === $managerFilter,
            ));
        }

        $projectIds = array_map(
            static fn (ProjectScorecard $item): string => $item->project->getProjectId(),
            $filteredScorecards,
        );

        $budgetData = $this->preloadBudgets($projectIds, $cutOff);

        /** @var list<array{scorecard: ProjectScorecard, bsc: BalancedScorecardReport, planned: int, executed: int, source: string, eac: int|null, ev: int, pv: int, ac: int}> $evaluated */
        $evaluated = [];

        foreach ($filteredScorecards as $scorecard) {
            $project = $scorecard->project;
            $projectId = $project->getProjectId();
            $bsc = $this->balancedScorecardService->forProject($project, ['corte' => $cutOff->toDateString()]);
            $evm = $this->earnedValueService->calculate($project, $cutOff);
            $budget = $budgetData[$projectId] ?? ['planned' => 0, 'executed' => 0, 'source' => 'none'];

            $evaluated[] = [
                'scorecard' => $scorecard,
                'bsc' => $bsc,
                'planned' => $budget['planned'],
                'executed' => $budget['executed'],
                'source' => $budget['source'],
                'eac' => $evm !== null ? $evm->eacCents : null,
                'ev' => $evm !== null ? $evm->evCents : 0,
                'pv' => $evm !== null ? $evm->pvCents : 0,
                'ac' => $evm !== null ? $evm->acCents : 0,
            ];
        }

        $ranking = $this->buildRanking($evaluated, $sortDirection);
        $budgetSummary = $this->buildBudgetSummary($evaluated);
        $perspectiveOverview = $this->buildPerspectiveOverview($evaluated);

        $managers = array_values(array_map(
            static fn (array $row): array => ['id' => $row['manager_id'], 'name' => $row['name']],
            array_filter($base->byManager, static fn (array $row): bool => $row['manager_id'] !== 'unassigned'),
        ));

        $cleanFilters = array_filter([
            'salud' => $base->filters['salud'] ?? null,
            'fase' => $base->filters['fase'] ?? null,
            'gerente' => $managerFilter,
            'corte' => ! empty($filters['corte']) ? $cutOff->toDateString() : null,
            'orden' => $sortDirection !== 'best_first' ? $sortDirection : null,
        ], static fn (?string $val): bool => $val !== null);

        return new PortfolioBscReport(
            base: $base,
            cutOffDate: $cutOff->toDateString(),
            sortDirection: $sortDirection,
            ranking: $ranking,
            budgetSummary: $budgetSummary,
            perspectiveOverview: $perspectiveOverview,
            managers: $managers,
            filters: $cleanFilters,
        );
    }

    /**
     * Carga en bloque líneas base de costo, planes, actas y costos reales hasta la fecha de corte sin N+1.
     *
     * @param  list<string>  $projectIds
     * @return array<string, array{planned: int, executed: int, source: string}>
     */
    private function preloadBudgets(array $projectIds, Carbon $cutOff): array
    {
        if ($projectIds === []) {
            return [];
        }

        $baselines = $this->loadLatestCostBaselines($projectIds);
        $planTotals = $this->loadPlanBudgetTotals($projectIds);
        $charterTotals = $this->loadCharterBudgetTotals($projectIds);
        $executedTotals = $this->loadExecutedTotals($projectIds, $cutOff);

        $result = [];
        foreach ($projectIds as $pid) {
            [$planned, $source] = $this->resolvePlannedBudget($pid, $baselines, $planTotals, $charterTotals);
            $result[$pid] = [
                'planned' => $planned,
                'executed' => $executedTotals[$pid] ?? 0,
                'source' => $source,
            ];
        }

        return $result;
    }

    /**
     * @param  list<string>  $projectIds
     * @return array<string, int>
     */
    private function loadLatestCostBaselines(array $projectIds): array
    {
        /** @var array<string, array{version: int, cents: int}> $latest */
        $latest = [];
        $rows = PlanBaseline::query()
            ->whereIn('project_id', $projectIds)
            ->where('kind', BaselineKind::Cost->value)
            ->get();

        foreach ($rows as $baseline) {
            $pid = (string) $baseline->project_id;
            $version = (int) $baseline->version;
            if (! isset($latest[$pid]) || $version > $latest[$pid]['version']) {
                $latest[$pid] = ['version' => $version, 'cents' => $this->baselineTotalCents($baseline)];
            }
        }

        return array_map(static fn (array $entry): int => $entry['cents'], $latest);
    }

    private function baselineTotalCents(PlanBaseline $baseline): int
    {
        $total = (int) ($baseline->snapshot['total_cents'] ?? 0);
        if ($total > 0) {
            return $total;
        }

        $sum = 0;
        foreach ((array) ($baseline->snapshot['lines'] ?? []) as $line) {
            $sum += (int) ($line['amount_cents'] ?? 0);
        }

        return $sum;
    }

    /**
     * @param  list<string>  $projectIds
     * @return array<string, int>
     */
    private function loadPlanBudgetTotals(array $projectIds): array
    {
        $totals = [];
        foreach (ProjectPlan::query()->whereIn('project_id', $projectIds)->get() as $plan) {
            $sum = array_sum(array_map(
                static fn (array $line): int => (int) ($line['amount_cents'] ?? 0),
                (array) ($plan->budget_lines ?? []),
            ));
            if ($sum > 0) {
                $totals[(string) $plan->project_id] = $sum;
            }
        }

        return $totals;
    }

    /**
     * @param  list<string>  $projectIds
     * @return array<string, int>
     */
    private function loadCharterBudgetTotals(array $projectIds): array
    {
        $totals = [];
        foreach (ProjectCharter::query()->whereIn('project_id', $projectIds)->get() as $charter) {
            if ($charter->preliminary_budget_cents !== null && $charter->preliminary_budget_cents > 0) {
                $totals[(string) $charter->project_id] = (int) $charter->preliminary_budget_cents;
            }
        }

        return $totals;
    }

    /**
     * @param  list<string>  $projectIds
     * @return array<string, int>
     */
    private function loadExecutedTotals(array $projectIds, Carbon $cutOff): array
    {
        $totals = [];
        $logs = WorkLog::query()
            ->whereIn('project_id', $projectIds)
            ->where('worked_on', '<=', $cutOff->copy()->endOfDay())
            ->get();

        foreach ($logs as $log) {
            $pid = (string) $log->project_id;
            $totals[$pid] = ($totals[$pid] ?? 0) + (int) $log->amount_cents;
        }

        return $totals;
    }

    /**
     * @param  array<string, int>  $baselines
     * @param  array<string, int>  $plans
     * @param  array<string, int>  $charters
     * @return array{0: int, 1: string}
     */
    private function resolvePlannedBudget(string $pid, array $baselines, array $plans, array $charters): array
    {
        if (isset($baselines[$pid])) {
            return [$baselines[$pid], 'baseline'];
        }

        if (isset($plans[$pid])) {
            return [$plans[$pid], 'plan'];
        }

        if (isset($charters[$pid])) {
            return [$charters[$pid], 'charter'];
        }

        return [0, 'none'];
    }

    /**
     * @param  list<array{scorecard: ProjectScorecard, bsc: BalancedScorecardReport, planned: int, executed: int, source: string, eac: int|null, ev: int, pv: int, ac: int}>  $evaluated
     * @return list<PortfolioRankingRow>
     */
    private function buildRanking(array $evaluated, string $sortDirection): array
    {
        usort($evaluated, static function (array $a, array $b) use ($sortDirection): int {
            $aScore = $a['bsc']->healthScore;
            $bScore = $b['bsc']->healthScore;
            $aHealthRank = -$a['scorecard']->health->severityOrder(); // green=-3, amber=-2, red=-1 -> mayor = mejor
            $bHealthRank = -$b['scorecard']->health->severityOrder();
            $aReds = $a['bsc']->kpiCounts['red'];
            $bReds = $b['bsc']->kpiCounts['red'];
            $aName = $a['scorecard']->project->name;
            $bName = $b['scorecard']->project->name;

            if ($sortDirection === 'critical_first') {
                return [$aScore, -$aHealthRank, -$aReds, $aName] <=> [$bScore, -$bHealthRank, -$bReds, $bName];
            }

            return [$bScore, $aHealthRank, $aReds, $aName] <=> [$aScore, $bHealthRank, $bReds, $bName];
        });

        $rows = [];
        foreach ($evaluated as $index => $item) {
            $planned = $item['planned'];
            $executed = $item['executed'];
            $executionPercent = $planned > 0 ? round(($executed / $planned) * 100, 1) : null;

            $rows[] = new PortfolioRankingRow(
                rank: $index + 1,
                scorecard: $item['scorecard'],
                healthScore: $item['bsc']->healthScore,
                kpiCounts: $item['bsc']->kpiCounts,
                cpi: $item['bsc']->allMetrics['cpi']->value,
                spi: $item['bsc']->allMetrics['spi']->value,
                plannedBudgetCents: $planned,
                executedBudgetCents: $executed,
                budgetSource: $item['source'],
                executionPercent: $executionPercent,
            );
        }

        return $rows;
    }

    /**
     * @param  list<array{scorecard: ProjectScorecard, bsc: BalancedScorecardReport, planned: int, executed: int, source: string, eac: int|null, ev: int, pv: int, ac: int}>  $evaluated
     * @return array{planned_total_cents: int, executed_total_cents: int, remaining_cents: int, execution_percent: float|null, eac_total_cents: int|null, baseline_count: int, preliminary_count: int, without_budget_count: int}
     */
    private function buildBudgetSummary(array $evaluated): array
    {
        $plannedTotal = 0;
        $executedTotal = 0;
        $eacTotal = 0;
        $hasEac = false;
        $baselineCount = 0;
        $preliminaryCount = 0;
        $withoutBudgetCount = 0;

        foreach ($evaluated as $item) {
            $plannedTotal += $item['planned'];
            $executedTotal += $item['executed'];

            if ($item['eac'] !== null) {
                $eacTotal += $item['eac'];
                $hasEac = true;
            }

            if ($item['source'] === 'baseline') {
                $baselineCount++;
            } elseif (in_array($item['source'], ['plan', 'charter'], true)) {
                $preliminaryCount++;
            } else {
                $withoutBudgetCount++;
            }
        }

        return [
            'planned_total_cents' => $plannedTotal,
            'executed_total_cents' => $executedTotal,
            'remaining_cents' => $plannedTotal - $executedTotal,
            'execution_percent' => $plannedTotal > 0 ? round(($executedTotal / $plannedTotal) * 100, 1) : null,
            'eac_total_cents' => $hasEac ? $eacTotal : null,
            'baseline_count' => $baselineCount,
            'preliminary_count' => $preliminaryCount,
            'without_budget_count' => $withoutBudgetCount,
        ];
    }

    /**
     * @param  list<array{scorecard: ProjectScorecard, bsc: BalancedScorecardReport, planned: int, executed: int, source: string, eac: int|null, ev: int, pv: int, ac: int}>  $evaluated
     * @return array{
     *     financial: array{weighted_cpi: float|null, avg_budget_deviation: float|null, eac_vs_bac: float|null},
     *     client_stakeholders: array{accepted_deliverables_percent: float|null, avg_sponsor_satisfaction: float|null, open_incidents_total: int},
     *     internal_processes: array{weighted_spi: float|null, milestones_percent: float|null, approved_changes_total: int, rejected_changes_total: int, high_open_risks_total: int},
     *     learning_growth: array{lessons_total: int, avg_training_hours: float|null, global_rotation_percent: float|null}
     * }
     */
    private function buildPerspectiveOverview(array $evaluated): array
    {
        $sumEv = 0;
        $sumPv = 0;
        $sumAc = 0;
        $budgetDeviations = [];
        $eacRatios = [];
        $acceptedCount = 0;
        $deliveriesTotal = 0;
        $satisfactions = [];
        $openIncidentsTotal = 0;
        $milestonesDone = 0;
        $milestonesTotal = 0;
        $approvedChanges = 0;
        $rejectedChanges = 0;
        $highRisks = 0;
        $lessonsTotal = 0;
        $trainingHours = [];
        $rotations = [];

        foreach ($evaluated as $item) {
            $metrics = $item['bsc']->allMetrics;
            $sumEv += $item['ev'];
            $sumPv += $item['pv'];
            $sumAc += $item['ac'];

            if ($metrics['budget_deviation']->value !== null) {
                $budgetDeviations[] = $metrics['budget_deviation']->value;
            }
            if ($metrics['eac_vs_bac']->value !== null) {
                $eacRatios[] = $metrics['eac_vs_bac']->value;
            }

            $acceptedCount += (int) ($metrics['accepted_deliverables']->auxiliary['accepted'] ?? 0);
            $deliveriesTotal += (int) ($metrics['accepted_deliverables']->auxiliary['total'] ?? 0);

            if ($metrics['sponsor_satisfaction']->value !== null) {
                $satisfactions[] = $metrics['sponsor_satisfaction']->value;
            }

            $openIncidentsTotal += (int) ($metrics['client_incidents']->value ?? 0);
            $milestonesDone += (int) ($metrics['milestones_completed']->auxiliary['completed'] ?? 0);
            $milestonesTotal += (int) ($metrics['milestones_completed']->auxiliary['total'] ?? 0);
            $approvedChanges += (int) ($metrics['changes_ratio']->auxiliary['approved'] ?? 0);
            $rejectedChanges += (int) ($metrics['changes_ratio']->auxiliary['rejected'] ?? 0);
            $highRisks += (int) ($metrics['high_open_risks']->value ?? 0);
            $lessonsTotal += (int) ($metrics['lessons_learned']->value ?? 0);

            if ($metrics['team_training']->value !== null) {
                $trainingHours[] = $metrics['team_training']->value;
            }
            if ($metrics['team_rotation']->value !== null) {
                $rotations[] = $metrics['team_rotation']->value;
            }
        }

        return [
            'financial' => [
                'weighted_cpi' => $sumAc > 0 ? round($sumEv / $sumAc, 2) : null,
                'avg_budget_deviation' => $this->averageOf($budgetDeviations, 1),
                'eac_vs_bac' => $this->averageOf($eacRatios, 1),
            ],
            'client_stakeholders' => [
                'accepted_deliverables_percent' => $deliveriesTotal > 0 ? round(($acceptedCount / $deliveriesTotal) * 100, 1) : null,
                'avg_sponsor_satisfaction' => $this->averageOf($satisfactions, 2),
                'open_incidents_total' => $openIncidentsTotal,
            ],
            'internal_processes' => [
                'weighted_spi' => $sumPv > 0 ? round($sumEv / $sumPv, 2) : null,
                'milestones_percent' => $milestonesTotal > 0 ? round(($milestonesDone / $milestonesTotal) * 100, 1) : null,
                'approved_changes_total' => $approvedChanges,
                'rejected_changes_total' => $rejectedChanges,
                'high_open_risks_total' => $highRisks,
            ],
            'learning_growth' => [
                'lessons_total' => $lessonsTotal,
                'avg_training_hours' => $this->averageOf($trainingHours, 1),
                'global_rotation_percent' => $this->averageOf($rotations, 1),
            ],
        ];
    }

    /**
     * @param  list<float>  $values
     */
    private function averageOf(array $values, int $precision): ?float
    {
        if ($values === []) {
            return null;
        }

        return round(array_sum($values) / count($values), $precision);
    }
}
