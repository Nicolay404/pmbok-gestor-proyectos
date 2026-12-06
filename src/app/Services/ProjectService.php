<?php

namespace App\Services;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Exceptions\Phases\InvalidStatusTransition;
use App\Exceptions\Phases\ProjectNotActive;
use App\Exceptions\Phases\StaleProject;
use App\Models\DeliverableTemplate;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Carbon;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

/**
 * Alta, edición, reasignación y cambio de estado de proyectos (historias 1 y 4).
 */
class ProjectService
{
    private const EDITABLE_FIELDS = ['name', 'description', 'planned_start', 'planned_end', 'manager_id'];

    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Crea el proyecto en Inicio y Activo con una copia de la plantilla vigente (FR-001, FR-008).
     *
     * @param  array{name: string, description?: string|null, planned_start: string, planned_end: string, manager_id: string}  $data
     */
    public function create(array $data, User $actor): Project
    {
        $project = Project::query()->create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'planned_start' => Carbon::parse($data['planned_start'])->startOfDay(),
            'planned_end' => Carbon::parse($data['planned_end'])->startOfDay(),
            'manager_id' => (string) $data['manager_id'],
            'current_phase' => Phase::Initiation->value,
            'status' => ProjectStatus::Active->value,
            'version' => 1,
            'deliverables' => $this->copyTemplate(),
            'phase_transitions' => [],
            'created_by' => (string) $actor->getKey(),
        ]);

        $this->audit->record('project.created', 'project', $project->getProjectId(), null, $this->snapshot($project), $actor);

        return $project;
    }

    /**
     * Edita datos y gerente con control optimista de versión (FR-002, research R2).
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Project $project, array $data, int $version, User $actor): Project
    {
        $before = $this->snapshot($project);
        $changes = [];

        foreach (self::EDITABLE_FIELDS as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $changes[$field] = match ($field) {
                'planned_start', 'planned_end' => new UTCDateTime(Carbon::parse((string) $data[$field])->startOfDay()),
                'manager_id' => (string) $data[$field],
                default => $data[$field],
            };
        }

        $applied = $project->applyAtomicUpdate(
            ['version' => $version, 'status' => ['$nin' => [ProjectStatus::Closed->value, ProjectStatus::Cancelled->value]]],
            ['$set' => $changes, '$inc' => ['version' => 1]],
        );

        $fresh = $this->reloadOrFail($project, $applied);
        $after = $this->snapshot($fresh);

        $this->audit->record('project.updated', 'project', $fresh->getProjectId(), $before, $after, $actor);

        if ($before['manager_id'] !== $after['manager_id']) {
            $this->audit->record(
                'project.manager_changed',
                'project',
                $fresh->getProjectId(),
                ['manager_id' => $before['manager_id']],
                ['manager_id' => $after['manager_id']],
                $actor,
            );
        }

        return $fresh;
    }

    /**
     * Pausa, reactiva o cancela un proyecto con un motivo (FR-019, research R5).
     */
    public function changeStatus(Project $project, ProjectStatus $target, string $reason, int $version, User $actor): Project
    {
        if (! $project->status->canChangeTo($target)) {
            throw new InvalidStatusTransition;
        }

        $applied = $project->applyAtomicUpdate(
            ['version' => $version, 'status' => $project->status->value],
            ['$set' => ['status' => $target->value, 'status_reason' => $reason], '$inc' => ['version' => 1]],
        );

        $fresh = $this->reloadOrFail($project, $applied);

        $this->audit->record(
            'project.status_changed',
            'project',
            $fresh->getProjectId(),
            ['status' => $project->status->value, 'status_reason' => $project->status_reason],
            ['status' => $fresh->status->value, 'status_reason' => $reason],
            $actor,
        );

        return $fresh;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function copyTemplate(): array
    {
        $templates = DeliverableTemplate::query()->where('active', true)->get()
            ->sortBy(fn (DeliverableTemplate $template): string => sprintf('%d-%05d', $template->phase->order(), $template->order));

        return $templates->map(fn (DeliverableTemplate $template): array => [
            'id' => (string) new ObjectId,
            'key' => $template->key,
            'template_id' => (string) $template->getKey(),
            'origin' => 'template',
            'phase' => $template->phase->value,
            'name' => $template->name,
            'description' => $template->description,
            'domains' => $template->domains ?? [],
            'mandatory' => $template->mandatory,
            'order' => $template->order,
            'status' => 'pending',
            'evidence' => null,
            'comment' => null,
            'completed_by' => null,
            'completed_at' => null,
            'added_by' => null,
        ])->values()->all();
    }

    private function reloadOrFail(Project $project, bool $applied): Project
    {
        $fresh = $project->fresh();

        if ($fresh === null) {
            throw new StaleProject;
        }

        if (! $applied) {
            throw $fresh->status->isFinal() ? new ProjectNotActive : new StaleProject;
        }

        return $fresh;
    }

    /**
     * @return array{name: string, description: string|null, planned_start: string|null, planned_end: string|null, manager_id: string|null}
     */
    private function snapshot(Project $project): array
    {
        return [
            'name' => $project->name,
            'description' => $project->description,
            'planned_start' => $project->planned_start->toDateString(),
            'planned_end' => $project->planned_end->toDateString(),
            'manager_id' => $project->getProjectManagerId(),
        ];
    }
}
