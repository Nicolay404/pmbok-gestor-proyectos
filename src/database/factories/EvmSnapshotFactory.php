<?php

namespace Database\Factories;

use App\Models\EvmSnapshot;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EvmSnapshot>
 */
class EvmSnapshotFactory extends Factory
{
    protected $model = EvmSnapshot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => null,
            'cut_off_date' => now()->toDateString(),
            'note' => 'Corte mensual de seguimiento.',
            'bac_cents' => 1_000_000,
            'pv_cents' => 500_000,
            'ev_cents' => 500_000,
            'ac_cents' => 500_000,
            'cv_cents' => 0,
            'sv_cents' => 0,
            'cpi' => 1.0,
            'spi' => 1.0,
            'eac_cents' => 1_000_000,
            'etc_cents' => 500_000,
            'vac_cents' => 0,
            'cpi_status' => 'green',
            'spi_status' => 'green',
            'overall_status' => 'green',
            'baseline_versions' => ['scope' => 1, 'schedule' => 1, 'cost' => 1],
            'activities' => [],
            'unlinked_actual_cost_cents' => 0,
            'recorded_by' => null,
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn (): array => [
            'project_id' => $project->getProjectId(),
            'recorded_by' => $project->getProjectManagerId(),
        ]);
    }
}
