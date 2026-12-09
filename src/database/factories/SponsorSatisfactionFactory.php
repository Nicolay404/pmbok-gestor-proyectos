<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\SponsorSatisfaction;
use App\Models\Stakeholder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<SponsorSatisfaction>
 */
class SponsorSatisfactionFactory extends Factory
{
    protected $model = SponsorSatisfaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => '',
            'stakeholder_id' => '',
            'stakeholder_name' => 'Sponsor de prueba',
            'stakeholder_role' => 'Sponsor ejecutivo',
            'score' => 4,
            'evaluated_on' => Carbon::today(),
            'context' => 'Revisión de entregable',
            'comment' => 'Cumple los criterios acordados.',
            'recorded_by' => '',
        ];
    }

    public function forProject(Project $project, Stakeholder $stakeholder, User $actor): self
    {
        return $this->state([
            'project_id' => $project->getProjectId(),
            'stakeholder_id' => (string) $stakeholder->getKey(),
            'stakeholder_name' => $stakeholder->name,
            'stakeholder_role' => $stakeholder->role,
            'recorded_by' => (string) $actor->getKey(),
        ]);
    }
}
