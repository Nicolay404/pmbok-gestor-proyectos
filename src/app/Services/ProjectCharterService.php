<?php

namespace App\Services;

use App\Data\CharterData;
use App\Data\Evidence;
use App\Enums\CharterEventType;
use App\Enums\CharterStatus;
use App\Enums\Phase;
use App\Enums\StakeholderStatus;
use App\Exceptions\Initiation\CharterIncomplete;
use App\Exceptions\Initiation\CharterNotEditable;
use App\Exceptions\Initiation\StakeholderInactive;
use App\Exceptions\Initiation\StaleCharter;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Acta de constitución (FR-008 a FR-015). Cada transición es una sola actualización condicional
 * por `version` y `status` con `$push` al historial (research R2); después marca al sponsor como usado,
 * audita y sincroniza los entregables de Inicio (research R3).
 */
class ProjectCharterService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly StakeholderService $stakeholders,
        private readonly InitiationDeliverableSync $sync,
    ) {}

    public function forProject(Project $project): ?ProjectCharter
    {
        return ProjectCharter::query()->where('project_id', $project->getProjectId())->first();
    }

    /**
     * Guarda el borrador; lo crea si no existe (`version` 0). Todos los campos son opcionales.
     */
    public function saveDraft(Project $project, int $version, CharterData $data, User $actor): ProjectCharter
    {
        $this->ensureWritable($project);
        $sponsor = $data->sponsorId !== null ? $this->activeStakeholder($project, $data->sponsorId) : null;
        $charter = $this->forProject($project);

        if ($charter === null) {
            $before = null;
            $charter = $this->create($project, $version, $data, $actor);
        } else {
            $before = $this->auditView($charter);
            $this->update($charter, $version, $data, $actor);
            $charter = $this->reload($charter);
        }

        if ($sponsor !== null) {
            $this->stakeholders->markUsed($sponsor);
        }

        $this->audit->record('charter.saved', 'project_charter', (string) $charter->getKey(), $before, $this->auditView($charter), $actor);
        $this->sync->sync($project, $actor);

        return $charter;
    }

    /**
     * Registra la decisión del sponsor sobre el acta completa (FR-011, FR-012).
     */
    public function recordDecision(Project $project, int $version, bool $approved, Carbon $decidedOn, string $comment, ?UploadedFile $attachment, User $actor): ProjectCharter
    {
        $this->ensureWritable($project);
        $charter = $this->forProject($project) ?? throw new CharterIncomplete(array_values(ProjectCharter::REQUIRED_FIELDS));

        if ($charter->isApproved()) {
            throw new CharterNotEditable;
        }

        $missing = $charter->missingFields();
        if ($missing !== []) {
            throw new CharterIncomplete($missing);
        }

        $sponsor = $this->activeStakeholder($project, (string) $charter->sponsor_id);
        $type = $approved ? CharterEventType::Approved : CharterEventType::Rejected;
        $stored = $attachment !== null ? Evidence::storeFile($attachment, $project->getProjectId()) : null;

        $event = $this->event($type, $actor, $comment, [
            'sponsor' => ['stakeholder_id' => (string) $sponsor->getKey(), 'name' => $sponsor->name, 'role' => $sponsor->role],
            'decided_on' => new UTCDateTime($decidedOn->copy()->startOfDay()),
            'attachment' => $stored,
        ]);

        $applied = $charter->applyAtomicUpdate(
            ['version' => $version, 'status' => CharterStatus::Draft->value],
            [
                '$set' => ['status' => ($approved ? CharterStatus::Approved : CharterStatus::Draft)->value, 'updated_by' => (string) $actor->getKey()],
                '$push' => ['history' => $event],
                '$inc' => ['version' => 1],
            ],
        );

        if (! $applied) {
            if ($stored !== null) {
                Storage::disk('local')->delete($stored['path']);
            }

            $this->explainFailure($charter);
        }

        $this->stakeholders->markUsed($sponsor);
        $this->audit->record(
            $approved ? 'charter.approved' : 'charter.rejected',
            'project_charter',
            (string) $charter->getKey(),
            ['status' => CharterStatus::Draft->value],
            ['status' => ($approved ? CharterStatus::Approved : CharterStatus::Draft)->value, 'event' => $event],
            $actor,
        );
        $this->sync->sync($project, $actor);

        return $this->reload($charter);
    }

    /**
     * Vuelve el acta aprobada a borrador con un motivo; la aprobación anterior se conserva (FR-014).
     */
    public function reopen(Project $project, int $version, string $reason, User $actor): ProjectCharter
    {
        $this->ensureWritable($project);
        $charter = $this->forProject($project);

        if ($charter === null || ! $charter->isApproved()) {
            throw new CharterNotEditable('Solo se puede reabrir un acta aprobada.');
        }

        $event = $this->event(CharterEventType::Reopened, $actor, $reason, ['sponsor' => null, 'decided_on' => null, 'attachment' => null]);

        $applied = $charter->applyAtomicUpdate(
            ['version' => $version, 'status' => CharterStatus::Approved->value],
            [
                '$set' => ['status' => CharterStatus::Draft->value, 'updated_by' => (string) $actor->getKey()],
                '$push' => ['history' => $event],
                '$inc' => ['version' => 1],
            ],
        );

        if (! $applied) {
            throw new StaleCharter;
        }

        $this->audit->record(
            'charter.reopened',
            'project_charter',
            (string) $charter->getKey(),
            ['status' => CharterStatus::Approved->value],
            ['status' => CharterStatus::Draft->value, 'comment' => $reason],
            $actor,
        );
        $this->sync->sync($project, $actor);

        return $this->reload($charter);
    }

    private function create(Project $project, int $version, CharterData $data, User $actor): ProjectCharter
    {
        if ($version !== 0) {
            throw new StaleCharter;
        }

        try {
            return ProjectCharter::query()->create(array_merge($data->attributes(), [
                'project_id' => $project->getProjectId(),
                'status' => CharterStatus::Draft->value,
                'version' => 1,
                'history' => [],
                'created_by' => (string) $actor->getKey(),
                'updated_by' => (string) $actor->getKey(),
            ]));
        } catch (BulkWriteException) {
            // Otra petición creó el acta a la vez: el índice único lo impide (data-model.md).
            throw new StaleCharter;
        }
    }

    private function update(ProjectCharter $charter, int $version, CharterData $data, User $actor): void
    {
        if ($charter->isApproved()) {
            throw new CharterNotEditable;
        }

        $set = array_map(
            static fn (mixed $value): mixed => $value instanceof DateTimeInterface ? new UTCDateTime($value) : $value,
            $data->attributes(),
        );

        $applied = $charter->applyAtomicUpdate(
            ['version' => $version, 'status' => CharterStatus::Draft->value],
            ['$set' => $set + ['updated_by' => (string) $actor->getKey()], '$inc' => ['version' => 1]],
        );

        if (! $applied) {
            $this->explainFailure($charter);
        }
    }

    private function ensureWritable(Project $project): void
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        if ($project->current_phase !== Phase::Initiation) {
            throw new CharterNotEditable('El acta solo se modifica durante la fase de Inicio.');
        }
    }

    private function activeStakeholder(Project $project, string $stakeholderId): Stakeholder
    {
        $stakeholder = Stakeholder::query()
            ->where('project_id', $project->getProjectId())
            ->where('status', StakeholderStatus::Active->value)
            ->find($stakeholderId);

        return $stakeholder instanceof Stakeholder ? $stakeholder : throw new StakeholderInactive;
    }

    /**
     * Subdocumento `CharterEvent` (data-model.md).
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function event(CharterEventType $type, User $actor, string $comment, array $extra): array
    {
        return array_merge([
            'id' => (string) new ObjectId,
            'type' => $type->value,
        ], $extra, [
            'comment' => $comment,
            'recorded_by' => (string) $actor->getKey(),
            'recorded_at' => new UTCDateTime(now()),
        ]);
    }

    private function explainFailure(ProjectCharter $charter): never
    {
        throw $this->reload($charter)->isApproved() ? new CharterNotEditable : new StaleCharter;
    }

    private function reload(ProjectCharter $charter): ProjectCharter
    {
        return $charter->fresh() ?? throw new StaleCharter;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditView(ProjectCharter $charter): array
    {
        return [
            'status' => $charter->status->value,
            'version' => $charter->version,
            'objective' => $charter->objective,
            'business_justification' => $charter->business_justification,
            'high_level_scope' => $charter->high_level_scope,
            'preliminary_budget_cents' => $charter->preliminary_budget_cents,
            'preliminary_start' => $charter->preliminary_start?->toDateString(),
            'preliminary_end' => $charter->preliminary_end?->toDateString(),
            'sponsor_id' => $charter->sponsor_id,
            'assumptions' => $charter->assumptions,
            'constraints' => $charter->constraints,
        ];
    }
}
