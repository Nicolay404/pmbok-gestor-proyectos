<?php

namespace Database\Factories;

use App\Models\KpiSnapshot;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<KpiSnapshot>
 */
class KpiSnapshotFactory extends Factory
{
    protected $model = KpiSnapshot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => '',
            'cut_off_date' => Carbon::today(),
            'note' => 'Corte mensual de CMI',
            'metrics' => [
                'cpi' => 1.0,
                'budget_deviation' => 0.0,
                'eac_vs_bac' => 100.0,
                'accepted_deliverables' => 100.0,
                'sponsor_satisfaction' => 4.5,
                'client_incidents' => 0,
                'spi' => 1.0,
                'milestones_completed' => 100.0,
                'changes_ratio' => 1,
                'high_open_risks' => 0,
                'lessons_learned' => 4,
                'team_training' => 12.0,
                'team_rotation' => 0.0,
            ],
            'health_score' => 95.0,
            'recorded_by' => '',
        ];
    }

    public function forProject(Project $project, User $actor): self
    {
        return $this->state([
            'project_id' => $project->getProjectId(),
            'recorded_by' => (string) $actor->getKey(),
        ]);
    }
}
