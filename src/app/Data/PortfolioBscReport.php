<?php

namespace App\Data;

/**
 * Informe consolidado del CMI completo del portafolio (spec 010, data-model.md §5).
 */
readonly class PortfolioBscReport
{
    /**
     * @param  list<PortfolioRankingRow>  $ranking
     * @param  array{
     *     planned_total_cents: int,
     *     executed_total_cents: int,
     *     remaining_cents: int,
     *     execution_percent: float|null,
     *     eac_total_cents: int|null,
     *     baseline_count: int,
     *     preliminary_count: int,
     *     without_budget_count: int
     * }  $budgetSummary
     * @param  array{
     *     financial: array{weighted_cpi: float|null, avg_budget_deviation: float|null, eac_vs_bac: float|null},
     *     client_stakeholders: array{accepted_deliverables_percent: float|null, avg_sponsor_satisfaction: float|null, open_incidents_total: int},
     *     internal_processes: array{weighted_spi: float|null, milestones_percent: float|null, approved_changes_total: int, rejected_changes_total: int, high_open_risks_total: int},
     *     learning_growth: array{lessons_total: int, avg_training_hours: float|null, global_rotation_percent: float|null}
     * }  $perspectiveOverview
     * @param  list<array{id: string, name: string}>  $managers
     * @param  array<string, string>  $filters
     */
    public function __construct(
        public PortfolioScorecard $base,
        public string $cutOffDate,
        public string $sortDirection,
        public array $ranking,
        public array $budgetSummary,
        public array $perspectiveOverview,
        public array $managers,
        public array $filters = [],
    ) {}
}
