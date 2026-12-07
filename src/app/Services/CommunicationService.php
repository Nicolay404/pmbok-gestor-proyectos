<?php

namespace App\Services;

use App\Enums\StakeholderStatus;
use App\Exceptions\Phases\ProjectNotActive;
use App\Exceptions\Planning\InvalidOwner;
use App\Models\Communication;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\Planning\OwnerResolver;
use Illuminate\Support\Collection;

/**
 * Plan de comunicaciones del proyecto (FR-021, research R12): qué se comunica, a qué interesados, con qué frecuencia,
 * por qué medio y quién es responsable. Se edita en cualquier fase con el proyecto Activo, también con las líneas base congeladas.
 */
class CommunicationService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly OwnerResolver $owners,
        private readonly PlanningDeliverableSync $sync,
    ) {}

    /**
     * @return Collection<int, Communication>
     */
    public function forProject(Project $project): Collection
    {
        return Communication::query()->where('project_id', $project->getProjectId())->orderBy('created_at')->get()->values();
    }

    /**
     * @param  array<string, mixed>  $data  `information`, `stakeholder_ids`, `frequency`, `medium` y `owner`.
     *
     * @throws ProjectNotActive
     * @throws InvalidOwner
     */
    public function create(Project $project, array $data, User $actor): Communication
    {
        $this->ensureActive($project);

        $communication = Communication::query()->create($this->attributes($project, $data, null) + [
            'project_id' => $project->getProjectId(),
            'created_by' => (string) $actor->getKey(),
            'updated_by' => (string) $actor->getKey(),
        ]);

        $this->audit->record('communication.created', 'communication', (string) $communication->getKey(), null, $this->auditView($communication), $actor);
        $this->sync->sync($project, $actor);

        return $communication;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidOwner
     */
    public function update(Communication $communication, array $data, User $actor): Communication
    {
        $project = $this->projectOf($communication);
        $before = $this->auditView($communication);

        $communication->fill($this->attributes($project, $data, $communication) + ['updated_by' => (string) $actor->getKey()])->save();

        $this->audit->record('communication.updated', 'communication', (string) $communication->getKey(), $before, $this->auditView($communication), $actor);
        $this->sync->sync($project, $actor);

        return $communication;
    }

    public function delete(Communication $communication, User $actor): void
    {
        $project = $this->projectOf($communication);
        $before = $this->auditView($communication);

        $communication->delete();

        $this->audit->record('communication.deleted', 'communication', (string) $communication->getKey(), $before, null, $actor);
        $this->sync->sync($project, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws InvalidOwner
     */
    private function attributes(Project $project, array $data, ?Communication $current): array
    {
        return [
            'information' => trim((string) $data['information']),
            'stakeholder_ids' => $this->audience($project, array_map('strval', (array) $data['stakeholder_ids']), $current),
            'frequency' => (string) $data['frequency'],
            'medium' => (string) $data['medium'],
            'owner' => $this->owners->resolve($project, (string) $data['owner'], $current?->owner),
        ];
    }

    /**
     * Destinatarios: interesados activos del proyecto. Los que ya estaban en la comunicación se conservan aunque se
     * hayan desactivado, para no perder el historial al editarla.
     *
     * @param  list<string>  $ids
     * @return list<string>
     *
     * @throws InvalidOwner
     */
    private function audience(Project $project, array $ids, ?Communication $current): array
    {
        $ids = array_values(array_unique($ids));
        $kept = $current !== null ? $current->stakeholder_ids : [];

        $valid = Stakeholder::query()
            ->where('project_id', $project->getProjectId())
            ->where('status', StakeholderStatus::Active->value)
            ->get()
            ->map(fn (Stakeholder $stakeholder): string => (string) $stakeholder->getKey())
            ->all();

        foreach ($ids as $id) {
            if (! in_array($id, $valid, true) && ! in_array($id, $kept, true)) {
                throw new InvalidOwner('Elige destinatarios entre los interesados activos de este proyecto.');
            }
        }

        return $ids;
    }

    private function projectOf(Communication $communication): Project
    {
        $project = $communication->project;

        if ($project === null) {
            throw new ProjectNotActive;
        }

        $this->ensureActive($project);

        return $project;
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
    private function auditView(Communication $communication): array
    {
        return [
            'information' => $communication->information,
            'stakeholder_ids' => $communication->stakeholder_ids,
            'frequency' => $communication->frequency->value,
            'medium' => $communication->medium->value,
            'owner' => $communication->owner,
        ];
    }
}
