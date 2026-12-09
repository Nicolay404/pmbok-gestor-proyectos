<?php

namespace App\Services;

use App\Exceptions\Execution\MemberNotAssignable;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\TrainingRecord;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Captura y consulta de horas de capacitación del equipo por proyecto (spec 010, ADR-002 D2).
 */
class TeamTrainingService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @return Collection<int, TrainingRecord>
     */
    public function forProject(
        Project $project,
        ?CarbonInterface $from = null,
        ?CarbonInterface $to = null,
    ): Collection {
        $query = TrainingRecord::query()->where('project_id', $project->getProjectId());

        if ($from !== null) {
            $query->where('trained_on', '>=', Carbon::instance($from)->startOfDay());
        }

        if ($to !== null) {
            $query->where('trained_on', '<=', Carbon::instance($to)->endOfDay());
        }

        return $query->orderByDesc('trained_on')->orderByDesc('created_at')->get()->values();
    }

    /**
     * @param  array{topic: string, hours: float|int|string, trained_on: string, notes?: string|null}  $data
     *
     * @throws ProjectNotActive
     * @throws MemberNotAssignable
     */
    public function record(Project $project, TeamMember $member, array $data, User $actor): TrainingRecord
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        if ($member->getProjectId() !== $project->getProjectId()) {
            throw new MemberNotAssignable;
        }

        $notes = isset($data['notes']) && trim((string) $data['notes']) !== ''
            ? trim((string) $data['notes'])
            : null;

        $record = TrainingRecord::query()->create([
            'project_id' => $project->getProjectId(),
            'team_member_id' => (string) $member->getKey(),
            'team_member_name' => $member->name,
            'topic' => trim((string) $data['topic']),
            'hours' => round((float) $data['hours'], 2),
            'trained_on' => Carbon::parse((string) $data['trained_on'])->startOfDay(),
            'notes' => $notes,
            'recorded_by' => (string) $actor->getKey(),
        ]);

        $this->audit->record('training_record.created', 'training_record', (string) $record->getKey(), null, [
            'project_id' => $project->getProjectId(),
            'team_member_name' => $record->team_member_name,
            'topic' => $record->topic,
            'hours' => $record->hours,
            'trained_on' => $record->trained_on->toDateString(),
        ], $actor);

        return $record;
    }

    /**
     * @throws ProjectNotActive
     */
    public function delete(TrainingRecord $record, User $actor): void
    {
        $project = $record->project;
        if ($project === null || ! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        $before = [
            'project_id' => $record->project_id,
            'team_member_name' => $record->team_member_name,
            'topic' => $record->topic,
            'hours' => $record->hours,
            'trained_on' => $record->trained_on->toDateString(),
        ];
        $id = (string) $record->getKey();

        $record->delete();

        $this->audit->record('training_record.deleted', 'training_record', $id, $before, null, $actor);
    }
}
