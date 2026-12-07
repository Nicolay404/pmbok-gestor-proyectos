<?php

namespace App\Services;

use App\Exceptions\Phases\ProjectNotActive;
use App\Exceptions\Planning\InvalidOwner;
use App\Models\Project;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\User;
use App\Services\Planning\OwnerResolver;
use Illuminate\Support\Collection;

/**
 * Registro de riesgos del proyecto (FR-019, research R10): severidad como probabilidad por impacto, estrategia de
 * respuesta y responsable. Se edita en cualquier fase con el proyecto Activo, también con las líneas base congeladas.
 */
class RiskService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly OwnerResolver $owners,
        private readonly PlanningDeliverableSync $sync,
    ) {}

    /**
     * Riesgos del proyecto, del más severo al menos severo (contrato para las specs 008 y 010).
     *
     * @return Collection<int, Risk>
     */
    public function forProject(Project $project): Collection
    {
        return Risk::query()
            ->where('project_id', $project->getProjectId())
            ->orderByDesc('severity')
            ->orderBy('created_at')
            ->get()
            ->values();
    }

    /**
     * @param  array<string, mixed>  $data  `description`, `category_id`, `probability`, `impact`, `response_strategy`, `response_plan` y `owner`.
     *
     * @throws ProjectNotActive
     * @throws InvalidOwner
     */
    public function create(Project $project, array $data, User $actor): Risk
    {
        $this->ensureActive($project);

        $risk = Risk::query()->create($this->attributes($project, $data, null) + [
            'project_id' => $project->getProjectId(),
            'created_by' => (string) $actor->getKey(),
            'updated_by' => (string) $actor->getKey(),
        ]);

        $this->audit->record('risk.created', 'risk', (string) $risk->getKey(), null, $this->auditView($risk), $actor);
        $this->sync->sync($project, $actor);

        return $risk;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidOwner
     */
    public function update(Risk $risk, array $data, User $actor): Risk
    {
        $project = $this->projectOf($risk);
        $before = $this->auditView($risk);

        $risk->fill($this->attributes($project, $data, $risk) + ['updated_by' => (string) $actor->getKey()])->save();

        $this->audit->record('risk.updated', 'risk', (string) $risk->getKey(), $before, $this->auditView($risk), $actor);
        $this->sync->sync($project, $actor);

        return $risk;
    }

    public function delete(Risk $risk, User $actor): void
    {
        $project = $this->projectOf($risk);
        $before = $this->auditView($risk);

        $risk->delete();

        $this->audit->record('risk.deleted', 'risk', (string) $risk->getKey(), $before, null, $actor);
        $this->sync->sync($project, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws InvalidOwner
     */
    private function attributes(Project $project, array $data, ?Risk $current): array
    {
        $category = RiskCategory::query()->findOrFail((string) $data['category_id']);
        $probability = (int) $data['probability'];
        $impact = (int) $data['impact'];

        return [
            'description' => trim((string) $data['description']),
            'category_id' => (string) $category->getKey(),
            // Una categoría que no cambia conserva la copia de su nombre (FR-020).
            'category_name' => $current !== null && $current->category_id === (string) $category->getKey() ? $current->category_name : $category->name,
            'probability' => $probability,
            'impact' => $impact,
            'severity' => Risk::severityFor($probability, $impact),
            'response_strategy' => (string) $data['response_strategy'],
            'response_plan' => trim((string) $data['response_plan']),
            'owner' => $this->owners->resolve($project, (string) $data['owner'], $current?->owner),
        ];
    }

    private function projectOf(Risk $risk): Project
    {
        $project = $risk->project;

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
    private function auditView(Risk $risk): array
    {
        return [
            'description' => $risk->description,
            'category_name' => $risk->category_name,
            'probability' => $risk->probability,
            'impact' => $risk->impact,
            'severity' => $risk->severity,
            'response_strategy' => $risk->response_strategy->value,
            'response_plan' => $risk->response_plan,
            'owner' => $risk->owner,
        ];
    }
}
