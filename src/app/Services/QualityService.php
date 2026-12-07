<?php

namespace App\Services;

use App\Exceptions\Phases\ProjectNotActive;
use App\Exceptions\Planning\PlanItemNotFound;
use App\Models\Project;
use App\Models\QualityCriterion;
use App\Models\User;
use App\Services\Planning\ScopeTree;
use Illuminate\Support\Collection;

/**
 * Criterios de calidad y de aceptación del proyecto (FR-022, research R12). Aplican a un elemento de alcance o al proyecto
 * en general. Se editan en cualquier fase con el proyecto Activo, también con las líneas base congeladas.
 */
class QualityService
{
    public function __construct(
        private readonly PlanningService $planning,
        private readonly AuditLogger $audit,
        private readonly PlanningDeliverableSync $sync,
    ) {}

    /**
     * Criterios del proyecto (contrato para las specs 007 y 009).
     *
     * @return Collection<int, QualityCriterion>
     */
    public function forProject(Project $project): Collection
    {
        return QualityCriterion::query()->where('project_id', $project->getProjectId())->orderBy('created_at')->get()->values();
    }

    /**
     * @param  array<string, mixed>  $data  `scope_item_id`, `description`, `metric` y `verification_method`.
     *
     * @throws ProjectNotActive
     * @throws PlanItemNotFound
     */
    public function create(Project $project, array $data, User $actor): QualityCriterion
    {
        $this->ensureActive($project);

        $criterion = QualityCriterion::query()->create($this->attributes($project, $data) + [
            'project_id' => $project->getProjectId(),
            'created_by' => (string) $actor->getKey(),
            'updated_by' => (string) $actor->getKey(),
        ]);

        $this->audit->record('quality_criterion.created', 'quality_criterion', (string) $criterion->getKey(), null, $this->auditView($criterion), $actor);
        $this->sync->sync($project, $actor);

        return $criterion;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws PlanItemNotFound
     */
    public function update(QualityCriterion $criterion, array $data, User $actor): QualityCriterion
    {
        $project = $this->projectOf($criterion);
        $before = $this->auditView($criterion);

        $criterion->fill($this->attributes($project, $data) + ['updated_by' => (string) $actor->getKey()])->save();

        $this->audit->record('quality_criterion.updated', 'quality_criterion', (string) $criterion->getKey(), $before, $this->auditView($criterion), $actor);
        $this->sync->sync($project, $actor);

        return $criterion;
    }

    public function delete(QualityCriterion $criterion, User $actor): void
    {
        $project = $this->projectOf($criterion);
        $before = $this->auditView($criterion);

        $criterion->delete();

        $this->audit->record('quality_criterion.deleted', 'quality_criterion', (string) $criterion->getKey(), $before, null, $actor);
        $this->sync->sync($project, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws PlanItemNotFound
     */
    private function attributes(Project $project, array $data): array
    {
        $scopeId = isset($data['scope_item_id']) && $data['scope_item_id'] !== '' ? (string) $data['scope_item_id'] : null;

        if ($scopeId !== null) {
            $plan = $this->planning->forProject($project);

            if ($plan === null || ScopeTree::find($plan->scope_items, $scopeId) === null) {
                throw new PlanItemNotFound('El elemento de alcance elegido no existe en este proyecto.');
            }
        }

        return [
            'scope_item_id' => $scopeId,
            'description' => trim((string) $data['description']),
            'metric' => trim((string) $data['metric']),
            'verification_method' => trim((string) $data['verification_method']),
        ];
    }

    private function projectOf(QualityCriterion $criterion): Project
    {
        $project = $criterion->project;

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
    private function auditView(QualityCriterion $criterion): array
    {
        return [
            'scope_item_id' => $criterion->scope_item_id,
            'description' => $criterion->description,
            'metric' => $criterion->metric,
            'verification_method' => $criterion->verification_method,
        ];
    }
}
