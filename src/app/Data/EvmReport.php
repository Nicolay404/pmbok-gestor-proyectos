<?php

namespace App\Data;

use App\Enums\HealthStatus;

/**
 * Informe inmutable de valor ganado (EVM) calculado a una fecha de corte (spec 008, FR-001 a FR-006).
 * Todos los importes están en centavos de dólar para evitar imprecisiones de coma flotante.
 */
readonly class EvmReport
{
    /**
     * @param  array{scope: int|null, schedule: int|null, cost: int|null}  $baselineVersions
     * @param  list<array{
     *     activity_id: string,
     *     name: string,
     *     start: string,
     *     end: string,
     *     is_milestone: bool,
     *     bac_cents: int,
     *     planned_ratio: float,
     *     pv_cents: int,
     *     progress: float,
     *     ev_cents: int,
     *     ac_cents: int
     * }>  $activities
     */
    public function __construct(
        public string $cutOffDate,
        public int $bacCents,
        public int $pvCents,
        public int $evCents,
        public int $acCents,
        public int $cvCents,
        public int $svCents,
        public ?float $cpi,
        public ?float $spi,
        public ?int $eacCents,
        public ?int $etcCents,
        public ?int $vacCents,
        public ?HealthStatus $cpiStatus,
        public ?HealthStatus $spiStatus,
        public ?HealthStatus $overallStatus,
        public array $baselineVersions,
        public array $activities,
        public int $unlinkedActualCostCents,
    ) {}

    /**
     * Convierte el informe al formato de persistencia para `evm_snapshots`.
     *
     * @return array<string, mixed>
     */
    public function toSnapshotAttributes(): array
    {
        return [
            'cut_off_date' => $this->cutOffDate,
            'bac_cents' => $this->bacCents,
            'pv_cents' => $this->pvCents,
            'ev_cents' => $this->evCents,
            'ac_cents' => $this->acCents,
            'cv_cents' => $this->cvCents,
            'sv_cents' => $this->svCents,
            'cpi' => $this->cpi,
            'spi' => $this->spi,
            'eac_cents' => $this->eacCents,
            'etc_cents' => $this->etcCents,
            'vac_cents' => $this->vacCents,
            'cpi_status' => $this->cpiStatus?->value,
            'spi_status' => $this->spiStatus?->value,
            'overall_status' => $this->overallStatus?->value,
            'baseline_versions' => $this->baselineVersions,
            'activities' => $this->activities,
            'unlinked_actual_cost_cents' => $this->unlinkedActualCostCents,
        ];
    }
}
