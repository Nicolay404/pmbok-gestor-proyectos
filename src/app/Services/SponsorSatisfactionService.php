<?php

namespace App\Services;

use App\Exceptions\Initiation\StakeholderInactive;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\Project;
use App\Models\SponsorSatisfaction;
use App\Models\Stakeholder;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Captura y consulta de evaluaciones de satisfacción del sponsor (1 a 5) por proyecto (spec 010, ADR-002 D2).
 */
class SponsorSatisfactionService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @return Collection<int, SponsorSatisfaction>
     */
    public function forProject(
        Project $project,
        ?CarbonInterface $from = null,
        ?CarbonInterface $to = null,
    ): Collection {
        $query = SponsorSatisfaction::query()->where('project_id', $project->getProjectId());

        if ($from !== null) {
            $query->where('evaluated_on', '>=', Carbon::instance($from)->startOfDay());
        }

        if ($to !== null) {
            $query->where('evaluated_on', '<=', Carbon::instance($to)->endOfDay());
        }

        return $query->orderByDesc('evaluated_on')->orderByDesc('created_at')->get()->values();
    }

    /**
     * @param  array{score: int|string, evaluated_on: string, context: string, comment?: string|null}  $data
     *
     * @throws ProjectNotActive
     * @throws StakeholderInactive
     */
    public function record(Project $project, Stakeholder $stakeholder, array $data, User $actor): SponsorSatisfaction
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        if ($stakeholder->getProjectId() !== $project->getProjectId() || ! $stakeholder->isActive()) {
            throw new StakeholderInactive;
        }

        $comment = isset($data['comment']) && trim((string) $data['comment']) !== ''
            ? trim((string) $data['comment'])
            : null;

        $record = SponsorSatisfaction::query()->create([
            'project_id' => $project->getProjectId(),
            'stakeholder_id' => (string) $stakeholder->getKey(),
            'stakeholder_name' => $stakeholder->name,
            'stakeholder_role' => $stakeholder->role,
            'score' => (int) $data['score'],
            'evaluated_on' => Carbon::parse((string) $data['evaluated_on'])->startOfDay(),
            'context' => trim((string) $data['context']),
            'comment' => $comment,
            'recorded_by' => (string) $actor->getKey(),
        ]);

        $this->audit->record('sponsor_satisfaction.created', 'sponsor_satisfaction', (string) $record->getKey(), null, [
            'project_id' => $project->getProjectId(),
            'stakeholder_name' => $record->stakeholder_name,
            'score' => $record->score,
            'evaluated_on' => $record->evaluated_on->toDateString(),
            'context' => $record->context,
        ], $actor);

        return $record;
    }

    /**
     * @throws ProjectNotActive
     */
    public function delete(SponsorSatisfaction $record, User $actor): void
    {
        $project = $record->project;
        if ($project === null || ! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        $before = [
            'project_id' => $record->project_id,
            'stakeholder_name' => $record->stakeholder_name,
            'score' => $record->score,
            'evaluated_on' => $record->evaluated_on->toDateString(),
            'context' => $record->context,
        ];
        $id = (string) $record->getKey();

        $record->delete();

        $this->audit->record('sponsor_satisfaction.deleted', 'sponsor_satisfaction', $id, $before, null, $actor);
    }
}
