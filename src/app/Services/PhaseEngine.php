<?php

namespace App\Services;

use App\Data\ApprovalData;
use App\Data\Evidence;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Enums\TransitionType;
use App\Exceptions\Phases\CannotRetreat;
use App\Exceptions\Phases\MandatoryDeliverablesPending;
use App\Exceptions\Phases\ProjectNotActive;
use App\Exceptions\Phases\StaleProject;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

/**
 * Motor de fases (FR-006 a FR-015, ADR-004). Cada operación es una única actualización condicional
 * del documento del proyecto: verificar, cambiar de fase y registrar el paso no pueden quedar a medias.
 */
class PhaseEngine
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Entregables obligatorios pendientes de la fase actual.
     *
     * @return list<array<string, mixed>>
     */
    public function missingMandatory(Project $project): array
    {
        return $project->missingMandatory();
    }

    public function canAdvance(Project $project): bool
    {
        return $project->status->allowsWork() && $this->missingMandatory($project) === [];
    }

    /**
     * Registra la aprobación del paso: si es favorable avanza (o cierra en Cierre); si es rechazada, solo la registra.
     */
    public function recordApproval(Project $project, int $version, ApprovalData $data, User $actor): Project
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        $from = $project->current_phase;
        $this->ensureNoMandatoryPending($project, $data->approved);

        $next = $from->next();
        $type = $data->approved ? TransitionType::Advance : TransitionType::Rejection;
        $to = $data->approved && $next !== null ? $next : $from;
        $attachment = $data->attachment !== null ? Evidence::storeFile($data->attachment, $project->getProjectId()) : null;

        $transition = $this->transition($type, $from, $to, $actor, $data->comment, [
            'approver' => $this->approver($data),
            'approved_on' => new UTCDateTime($data->approvedOn->copy()->startOfDay()),
            'attachment' => $attachment,
        ]);

        $filter = ['version' => $version, 'status' => ProjectStatus::Active->value, 'current_phase' => $from->value];
        $set = [];

        if ($data->approved) {
            // FR-012 también dentro de la escritura: ningún obligatorio pendiente en la fase de origen.
            $filter['deliverables'] = ['$not' => ['$elemMatch' => [
                'phase' => $from->value,
                'mandatory' => true,
                'status' => 'pending',
            ]]];

            $set = $next !== null ? ['current_phase' => $next->value] : ['status' => ProjectStatus::Closed->value];
        }

        $update = ['$push' => ['phase_transitions' => $transition], '$inc' => ['version' => 1]];
        if ($set !== []) {
            $update['$set'] = $set;
        }

        if (! $project->applyAtomicUpdate($filter, $update)) {
            if ($attachment !== null) {
                Storage::disk('local')->delete($attachment['path']);
            }

            $this->explainFailure($project, $version, $data->approved);
        }

        $fresh = $this->reload($project);

        $this->audit->record(
            $data->approved ? 'project.phase_advanced' : 'project.phase_rejected',
            'project',
            $fresh->getProjectId(),
            ['current_phase' => $from->value, 'status' => $project->status->value],
            [
                'current_phase' => $fresh->current_phase->value,
                'status' => $fresh->status->value,
                'approver' => $transition['approver'],
                'approved_on' => $data->approvedOn->toDateString(),
                'comment' => $data->comment,
            ],
            $actor,
        );

        return $fresh;
    }

    /**
     * El Superadmin vuelve el proyecto a la fase anterior con un motivo (FR-006a).
     */
    public function retreat(Project $project, int $version, string $reason, User $actor): Project
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        $from = $project->current_phase;
        $to = $from->previous();

        if ($to === null) {
            throw new CannotRetreat;
        }

        $transition = $this->transition(TransitionType::Retreat, $from, $to, $actor, $reason, [
            'approver' => null,
            'approved_on' => null,
            'attachment' => null,
        ]);

        $applied = $project->applyAtomicUpdate(
            ['version' => $version, 'status' => ProjectStatus::Active->value, 'current_phase' => $from->value],
            [
                '$set' => ['current_phase' => $to->value],
                '$push' => ['phase_transitions' => $transition],
                '$inc' => ['version' => 1],
            ],
        );

        if (! $applied) {
            $this->explainFailure($project, $version, false);
        }

        $fresh = $this->reload($project);

        $this->audit->record(
            'project.phase_retreated',
            'project',
            $fresh->getProjectId(),
            ['current_phase' => $from->value],
            ['current_phase' => $to->value, 'reason' => $reason],
            $actor,
        );

        return $fresh;
    }

    private function ensureNoMandatoryPending(Project $project, bool $approved): void
    {
        $missing = $project->missingMandatory();

        if ($approved && $missing !== []) {
            throw new MandatoryDeliverablesPending(array_map(
                static fn (array $item): string => (string) ($item['name'] ?? ''),
                $missing,
            ));
        }
    }

    /**
     * Decide por qué no se aplicó la escritura, a partir del estado real del documento.
     */
    private function explainFailure(Project $project, int $version, bool $approved): never
    {
        $fresh = $this->reload($project);

        if (! $fresh->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        if ($fresh->version !== $version) {
            throw new StaleProject;
        }

        $this->ensureNoMandatoryPending($fresh, $approved);

        throw new StaleProject;
    }

    private function reload(Project $project): Project
    {
        return $project->fresh() ?? throw new StaleProject;
    }

    /**
     * Subdocumento PhaseTransition (data-model.md).
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function transition(TransitionType $type, Phase $from, Phase $to, User $actor, string $comment, array $extra): array
    {
        return array_merge([
            'id' => (string) new ObjectId,
            'type' => $type->value,
            'from_phase' => $from->value,
            'to_phase' => $to->value,
            'comment' => $comment,
            'recorded_by' => (string) $actor->getKey(),
            'recorded_at' => new UTCDateTime(now()),
        ], $extra);
    }

    /**
     * Persona que aprueba: referencia al interesado (spec 004) más la copia de su nombre y rol (FR-017, FR-018).
     *
     * @return array<string, string>
     */
    private function approver(ApprovalData $data): array
    {
        $approver = ['name' => $data->approverName, 'role' => $data->approverRole];

        return $data->stakeholderId !== null ? ['stakeholder_id' => $data->stakeholderId] + $approver : $approver;
    }
}
