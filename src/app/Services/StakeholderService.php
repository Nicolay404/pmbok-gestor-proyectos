<?php

namespace App\Services;

use App\Enums\Phase;
use App\Enums\StakeholderStatus;
use App\Exceptions\Initiation\SponsorCannotBeDeactivated;
use App\Exceptions\Initiation\StakeholderInUse;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Registro de interesados (FR-001 a FR-006). Cada escritura se audita y después sincroniza
 * los entregables de Inicio (research R3). Contrato para otras specs: `activeFor()` y `markUsed()`.
 */
class StakeholderService
{
    /**
     * Campos que el gerente edita (data-model.md, colección `stakeholders`).
     */
    public const array EDITABLE = ['name', 'role', 'organization', 'email', 'power', 'interest', 'engagement_strategy'];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly InitiationDeliverableSync $sync,
    ) {}

    /**
     * Interesados activos del proyecto, ordenados por nombre.
     *
     * @return Collection<int, Stakeholder>
     */
    public function activeFor(Project $project): Collection
    {
        return Stakeholder::query()
            ->where('project_id', $project->getProjectId())
            ->where('status', StakeholderStatus::Active->value)
            ->orderBy('name')
            ->get()
            ->values();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Project $project, array $data, User $actor): Stakeholder
    {
        $this->ensureActive($project);

        $stakeholder = Stakeholder::query()->create(array_merge($this->editable($data), [
            'project_id' => $project->getProjectId(),
            'status' => StakeholderStatus::Active->value,
            'used' => false,
            'created_by' => (string) $actor->getKey(),
        ]));

        $this->audit->record('stakeholder.created', 'stakeholder', (string) $stakeholder->getKey(), null, $this->auditView($stakeholder), $actor);
        $this->sync->sync($project, $actor);

        return $stakeholder;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Stakeholder $stakeholder, array $data, User $actor): Stakeholder
    {
        $project = $this->projectOf($stakeholder);
        $before = $this->auditView($stakeholder);

        $stakeholder->fill($this->editable($data))->save();

        $this->audit->record('stakeholder.updated', 'stakeholder', (string) $stakeholder->getKey(), $before, $this->auditView($stakeholder), $actor);
        $this->sync->sync($project, $actor);

        return $stakeholder;
    }

    /**
     * Retira al interesado conservando su historial (FR-003). El sponsor del acta no se desactiva en Inicio (FR-003b).
     */
    public function deactivate(Stakeholder $stakeholder, Carbon $on, string $reason, User $actor): Stakeholder
    {
        $project = $this->projectOf($stakeholder);

        if ($project->current_phase === Phase::Initiation && $this->isCharterSponsor($stakeholder)) {
            throw new SponsorCannotBeDeactivated;
        }

        $before = $this->auditView($stakeholder);
        $stakeholder->fill([
            'status' => StakeholderStatus::Inactive->value,
            'deactivated_on' => $on->copy()->startOfDay(),
            'deactivation_reason' => $reason,
        ])->save();

        $this->audit->record('stakeholder.deactivated', 'stakeholder', (string) $stakeholder->getKey(), $before, $this->auditView($stakeholder), $actor);
        $this->sync->sync($project, $actor);

        return $stakeholder;
    }

    public function reactivate(Stakeholder $stakeholder, User $actor): Stakeholder
    {
        $project = $this->projectOf($stakeholder);
        $before = $this->auditView($stakeholder);

        $stakeholder->fill([
            'status' => StakeholderStatus::Active->value,
            'deactivated_on' => null,
            'deactivation_reason' => null,
        ])->save();

        $this->audit->record('stakeholder.reactivated', 'stakeholder', (string) $stakeholder->getKey(), $before, $this->auditView($stakeholder), $actor);
        $this->sync->sync($project, $actor);

        return $stakeholder;
    }

    /**
     * Solo si nunca se usó; la condición va en la propia escritura (FR-003a, research R10).
     */
    public function delete(Stakeholder $stakeholder, User $actor): void
    {
        $project = $this->projectOf($stakeholder);
        $before = $this->auditView($stakeholder);

        $deleted = Stakeholder::query()
            ->where('_id', $stakeholder->getKey())
            ->where('used', false)
            ->delete();

        if ($deleted !== 1) {
            throw new StakeholderInUse;
        }

        $this->audit->record('stakeholder.deleted', 'stakeholder', (string) $stakeholder->getKey(), $before, null, $actor);
        $this->sync->sync($project, $actor);
    }

    /**
     * Marca monotónica: el interesado ya fue sponsor, decidió sobre el acta o aprobó un paso (research R10).
     */
    public function markUsed(Stakeholder $stakeholder): void
    {
        if ($stakeholder->used) {
            return;
        }

        $stakeholder->applyAtomicUpdate(['used' => false], ['$set' => ['used' => true]]);

        $stakeholder->used = true;
        $stakeholder->syncOriginalAttribute('used');
    }

    private function isCharterSponsor(Stakeholder $stakeholder): bool
    {
        return ProjectCharter::query()
            ->where('project_id', $stakeholder->getProjectId())
            ->where('sponsor_id', (string) $stakeholder->getKey())
            ->exists();
    }

    private function projectOf(Stakeholder $stakeholder): Project
    {
        $project = $stakeholder->project;

        if ($project === null || ! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        return $project;
    }

    private function ensureActive(Project $project): void
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function editable(array $data): array
    {
        $values = array_intersect_key($data, array_flip(self::EDITABLE));

        foreach (['organization', 'email'] as $optional) {
            $values[$optional] = isset($values[$optional]) && $values[$optional] !== '' ? (string) $values[$optional] : null;
        }

        $values['power'] = (int) ($values['power'] ?? 0);
        $values['interest'] = (int) ($values['interest'] ?? 0);

        return $values;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditView(Stakeholder $stakeholder): array
    {
        return [
            'project_id' => $stakeholder->project_id,
            'name' => $stakeholder->name,
            'role' => $stakeholder->role,
            'organization' => $stakeholder->organization,
            'email' => $stakeholder->email,
            'power' => $stakeholder->power,
            'interest' => $stakeholder->interest,
            'engagement_strategy' => $stakeholder->engagement_strategy,
            'status' => $stakeholder->status->value,
            'deactivated_on' => $stakeholder->deactivated_on?->toDateString(),
            'deactivation_reason' => $stakeholder->deactivation_reason,
        ];
    }
}
