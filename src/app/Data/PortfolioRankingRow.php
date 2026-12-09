<?php

namespace App\Data;

/**
 * Fila del ranking de salud y ejecución presupuestaria del portafolio (spec 010, data-model.md §5).
 */
readonly class PortfolioRankingRow
{
    /**
     * @param  array{green: int, amber: int, red: int, no_data: int}  $kpiCounts
     */
    public function __construct(
        public int $rank,
        public ProjectScorecard $scorecard,
        public float $healthScore,
        public array $kpiCounts,
        public ?float $cpi,
        public ?float $spi,
        public int $plannedBudgetCents,
        public int $executedBudgetCents,
        public string $budgetSource,
        public ?float $executionPercent,
    ) {}

    public function budgetSourceLabel(): string
    {
        return match ($this->budgetSource) {
            'baseline' => 'Línea base congelada',
            'plan' => 'Plan abierto',
            'charter' => 'Acta preliminar',
            default => 'Sin definir',
        };
    }
}
