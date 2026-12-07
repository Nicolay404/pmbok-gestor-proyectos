<?php

namespace App\Services;

use App\Data\DeliverableData;
use App\Data\Evidence;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Exceptions\Phases\CannotRemoveDeliverable;
use App\Exceptions\Phases\DeliverableManagedByArtifact;
use App\Exceptions\Phases\DeliverableNotFound;
use App\Exceptions\Phases\DeliverableNotInCurrentPhase;
use App\Exceptions\Phases\EvidenceRequired;
use App\Exceptions\Phases\PhaseAlreadyCompleted;
use App\Exceptions\Phases\ProjectNotActive;
use App\Exceptions\Phases\StaleProject;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

/**
 * Entregables del proyecto: completar con evidencia, reabrir y tailoring con opcionales (FR-008a, FR-010).
 * Las escrituras se condicionan al estado del proyecto y a la fase, no a la versión (research R2).
 */
class DeliverableService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function complete(Project $project, string $deliverableId, ?Evidence $evidence, ?string $comment, User $actor): Project
    {
        $this->ensureNotManaged($this->findOrFail($project, $deliverableId));

        return $this->completeDeliverable($project, $deliverableId, $evidence, $comment, $actor);
    }

    private function completeDeliverable(Project $project, string $deliverableId, ?Evidence $evidence, ?string $comment, User $actor): Project
    {
        $this->ensureActive($project);
        $deliverable = $this->findOrFail($project, $deliverableId);
        $this->ensureCurrentPhase($project, $deliverable);

        if (($deliverable['mandatory'] ?? false) === true && $evidence === null) {
            throw new EvidenceRequired;
        }

        $stored = $evidence?->persist($project->getProjectId());

        $applied = $project->applyAtomicUpdate(
            $this->deliverableFilter($project, $deliverableId),
            ['$set' => [
                'deliverables.$.status' => 'completed',
                'deliverables.$.evidence' => $stored,
                'deliverables.$.comment' => $comment,
                'deliverables.$.completed_by' => (string) $actor->getKey(),
                'deliverables.$.completed_at' => new UTCDateTime(now()),
            ]],
        );

        if (! $applied) {
            if (($stored['type'] ?? null) === 'file') {
                Storage::disk('local')->delete((string) $stored['path']);
            }

            $this->explainFailure($project);
        }

        $this->audit->record(
            'deliverable.completed',
            'project',
            $project->getProjectId(),
            $this->auditView($deliverable),
            ['deliverable_id' => $deliverableId, 'name' => $deliverable['name'] ?? null, 'status' => 'completed', 'evidence' => $stored, 'comment' => $comment],
            $actor,
        );

        return $this->reload($project);
    }

    /**
     * Para las specs 004 a 009: completa el entregable de la fase actual con esa `key`.
     * Devuelve false si no hay un entregable con esa clave en la fase actual (contracts/motor-fases.md).
     */
    public function completeByKey(Project $project, string $key, Evidence $evidence, User $actor): bool
    {
        foreach ($project->deliverablesFor($project->current_phase) as $deliverable) {
            if (($deliverable['key'] ?? null) === $key) {
                $this->completeDeliverable($project, (string) $deliverable['id'], $evidence, null, $actor);

                return true;
            }
        }

        return false;
    }

    /**
     * Para las specs 004 a 009: reabre el entregable completo de la fase actual con esa `key`.
     * Devuelve false si no está en la fase actual, si ya está pendiente o si el proyecto no admite cambios.
     * El actor nulo representa al sistema (research R6 de la spec 004).
     */
    public function reopenByKey(Project $project, string $key, ?User $actor): bool
    {
        $deliverable = null;

        foreach ($project->deliverablesFor($project->current_phase) as $item) {
            if (($item['key'] ?? null) === $key && ($item['status'] ?? null) === 'completed') {
                $deliverable = $item;
            }
        }

        if ($deliverable === null || ! $project->status->allowsWork()) {
            return false;
        }

        $deliverableId = (string) $deliverable['id'];
        $filter = $this->deliverableFilter($project, $deliverableId);
        $filter['deliverables']['$elemMatch']['status'] = 'completed';

        $applied = $project->applyAtomicUpdate($filter, ['$set' => [
            'deliverables.$.status' => 'pending',
            'deliverables.$.evidence' => null,
            'deliverables.$.completed_by' => null,
            'deliverables.$.completed_at' => null,
        ]]);

        if ($applied) {
            $this->audit->record(
                'deliverable.reopened',
                'project',
                $project->getProjectId(),
                $this->auditView($deliverable),
                ['deliverable_id' => $deliverableId, 'name' => $deliverable['name'] ?? null, 'status' => 'pending', 'evidence' => null],
                $actor,
            );
        }

        return $applied;
    }

    public function reopen(Project $project, string $deliverableId, User $actor): Project
    {
        $this->ensureActive($project);
        $deliverable = $this->findOrFail($project, $deliverableId);
        $this->ensureNotManaged($deliverable);
        $this->ensureCurrentPhase($project, $deliverable);

        $applied = $project->applyAtomicUpdate(
            $this->deliverableFilter($project, $deliverableId),
            ['$set' => [
                'deliverables.$.status' => 'pending',
                'deliverables.$.evidence' => null,
                'deliverables.$.completed_by' => null,
                'deliverables.$.completed_at' => null,
            ]],
        );

        if (! $applied) {
            $this->explainFailure($project);
        }

        $this->audit->record(
            'deliverable.reopened',
            'project',
            $project->getProjectId(),
            $this->auditView($deliverable),
            ['deliverable_id' => $deliverableId, 'name' => $deliverable['name'] ?? null, 'status' => 'pending', 'evidence' => null],
            $actor,
        );

        return $this->reload($project);
    }

    /**
     * El gerente añade un entregable opcional a la fase actual o a una futura (FR-008a).
     */
    public function addOptional(Project $project, Phase $phase, DeliverableData $data, User $actor): Project
    {
        $this->ensureActive($project);

        if ($phase->isBefore($project->current_phase)) {
            throw new PhaseAlreadyCompleted;
        }

        $orders = array_map(static fn (array $item): int => (int) ($item['order'] ?? 0), $project->deliverablesFor($phase));
        $deliverable = [
            'id' => (string) new ObjectId,
            'key' => null,
            'template_id' => null,
            'origin' => 'project',
            'phase' => $phase->value,
            'name' => $data->name,
            'description' => $data->description,
            'domains' => $data->domains,
            'mandatory' => false,
            'order' => ($orders === [] ? 0 : max($orders)) + 1,
            'status' => 'pending',
            'evidence' => null,
            'comment' => null,
            'completed_by' => null,
            'completed_at' => null,
            'added_by' => (string) $actor->getKey(),
        ];

        $applied = $project->applyAtomicUpdate(
            ['status' => ProjectStatus::Active->value, 'current_phase' => $project->current_phase->value],
            ['$push' => ['deliverables' => $deliverable]],
        );

        if (! $applied) {
            $this->explainFailure($project);
        }

        $this->audit->record('deliverable.added', 'project', $project->getProjectId(), null, $this->auditView($deliverable), $actor);

        return $this->reload($project);
    }

    /**
     * El gerente quita un opcional que añadió y que sigue pendiente.
     */
    public function removeOptional(Project $project, string $deliverableId, User $actor): Project
    {
        $this->ensureActive($project);
        $deliverable = $this->findOrFail($project, $deliverableId);

        if (($deliverable['origin'] ?? null) !== 'project' || ($deliverable['status'] ?? null) !== 'pending') {
            throw new CannotRemoveDeliverable;
        }

        $applied = $project->applyAtomicUpdate(
            [
                'status' => ProjectStatus::Active->value,
                'deliverables' => ['$elemMatch' => ['id' => $deliverableId, 'origin' => 'project', 'status' => 'pending']],
            ],
            ['$pull' => ['deliverables' => ['id' => $deliverableId]]],
        );

        if (! $applied) {
            $this->explainFailure($project);
        }

        $this->audit->record('deliverable.removed', 'project', $project->getProjectId(), $this->auditView($deliverable), null, $actor);

        return $this->reload($project);
    }

    /**
     * @return array<string, mixed>
     */
    private function deliverableFilter(Project $project, string $deliverableId): array
    {
        return [
            'status' => ProjectStatus::Active->value,
            'current_phase' => $project->current_phase->value,
            'deliverables' => ['$elemMatch' => ['id' => $deliverableId, 'phase' => $project->current_phase->value]],
        ];
    }

    /**
     * Los entregables gestionados por un artefacto solo cambian desde él (FR-016 de la spec 004, research R4).
     *
     * @param  array<string, mixed>  $deliverable
     */
    private function ensureNotManaged(array $deliverable): void
    {
        $managed = config('deliverables.managed_keys.'.($deliverable['key'] ?? ''));

        if (is_array($managed) && ($deliverable['key'] ?? null) !== null) {
            throw new DeliverableManagedByArtifact((string) $managed['artifact']);
        }
    }

    private function ensureActive(Project $project): void
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrFail(Project $project, string $deliverableId): array
    {
        return $project->findDeliverable($deliverableId) ?? throw new DeliverableNotFound;
    }

    /**
     * @param  array<string, mixed>  $deliverable
     */
    private function ensureCurrentPhase(Project $project, array $deliverable): void
    {
        if (($deliverable['phase'] ?? null) !== $project->current_phase->value) {
            throw new DeliverableNotInCurrentPhase;
        }
    }

    private function explainFailure(Project $project): never
    {
        $fresh = $this->reload($project);

        throw $fresh->status->allowsWork() ? new StaleProject : new ProjectNotActive;
    }

    private function reload(Project $project): Project
    {
        return $project->fresh() ?? throw new StaleProject;
    }

    /**
     * @param  array<string, mixed>  $deliverable
     * @return array<string, mixed>
     */
    private function auditView(array $deliverable): array
    {
        return [
            'deliverable_id' => $deliverable['id'] ?? null,
            'name' => $deliverable['name'] ?? null,
            'phase' => $deliverable['phase'] ?? null,
            'origin' => $deliverable['origin'] ?? null,
            'status' => $deliverable['status'] ?? null,
            'evidence' => $deliverable['evidence'] ?? null,
        ];
    }
}
