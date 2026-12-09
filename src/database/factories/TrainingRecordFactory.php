<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\TeamMember;
use App\Models\TrainingRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<TrainingRecord>
 */
class TrainingRecordFactory extends Factory
{
    protected $model = TrainingRecord::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => '',
            'team_member_id' => '',
            'team_member_name' => 'Integrante de prueba',
            'topic' => 'Pruebas automatizadas con Pest y análisis estático',
            'hours' => 8.0,
            'trained_on' => Carbon::today(),
            'notes' => 'Taller práctico del equipo.',
            'recorded_by' => '',
        ];
    }

    public function forProject(Project $project, TeamMember $member, User $actor): self
    {
        return $this->state([
            'project_id' => $project->getProjectId(),
            'team_member_id' => (string) $member->getKey(),
            'team_member_name' => $member->name,
            'recorded_by' => (string) $actor->getKey(),
        ]);
    }
}
