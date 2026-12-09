<?php

namespace App\Data;

use App\Enums\BscPerspective;
use App\Models\KpiSnapshot;
use App\Models\SponsorSatisfaction;
use App\Models\TrainingRecord;
use Illuminate\Support\Collection;

/**
 * Informe consolidado del CMI completo de un proyecto en cuatro perspectivas (spec 010, data-model.md §5).
 */
readonly class BalancedScorecardReport
{
    /**
     * @param  array<string, list<KpiMetric>>  $perspectives  Indexado por BscPerspective::value.
     * @param  array<string, KpiMetric>  $allMetrics  Indexado por código de KPI.
     * @param  array{green: int, amber: int, red: int, no_data: int}  $kpiCounts
     * @param  Collection<int, KpiSnapshot>  $snapshots
     * @param  Collection<int, SponsorSatisfaction>  $satisfactionRecords
     * @param  Collection<int, TrainingRecord>  $trainingRecords
     * @param  array<string, string>  $filters
     */
    public function __construct(
        public ProjectScorecard $base,
        public string $cutOffDate,
        public ?string $dateFrom,
        public ?string $dateTo,
        public ?BscPerspective $perspectiveFilter,
        public array $perspectives,
        public array $allMetrics,
        public float $healthScore,
        public array $kpiCounts,
        public Collection $snapshots,
        public Collection $satisfactionRecords,
        public Collection $trainingRecords,
        public array $filters = [],
    ) {}

    /**
     * @return list<KpiMetric>
     */
    public function metricsFor(BscPerspective $perspective): array
    {
        return $this->perspectives[$perspective->value] ?? [];
    }

    /**
     * @return array<string, float|null>
     */
    public function metricsMap(): array
    {
        $map = [];
        foreach ($this->allMetrics as $code => $metric) {
            $map[$code] = $metric->value;
        }

        return $map;
    }
}
