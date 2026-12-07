<?php

namespace App\Services;

use App\Enums\DevelopmentApproach;
use App\Enums\Phase;
use App\Enums\PlanStatus;
use App\Exceptions\Phases\ProjectNotActive;
use App\Exceptions\Planning\PlanFrozen;
use App\Exceptions\Planning\PlanLimitReached;
use App\Exceptions\Planning\StalePlan;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\Planning\ScopeTree;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Plan del proyecto (spec 006): lectura, creación en el primer guardado y la escritura atómica que usan los demás
 * servicios del plan (research R2). Cada escritura es una actualización condicional por `version` y `status = open`.
 */
class PlanningService
{
    /**
     * Listas embebidas con tope y su nombre en los mensajes (research R1).
     */
    private const array LIST_LABELS = [
        'scope_items' => 'elementos de alcance',
        'activities' => 'actividades',
        'budget_lines' => 'partidas',
    ];

    public function __construct(
        private readonly BaselineService $baselines,
        private readonly AuditLogger $audit,
        private readonly PlanningDeliverableSync $sync,
    ) {}

    /**
     * Lee el plan del proyecto. Antes corrige una congelación que quedó a medias (ADR-006).
     */
    public function forProject(Project $project): ?ProjectPlan
    {
        $this->baselines->reconcile($project);

        return ProjectPlan::query()->where('project_id', $project->getProjectId())->first();
    }

    /**
     * Devuelve el plan, y lo crea abierto y vacío si es el primer guardado.
     *
     * @throws ProjectNotActive
     * @throws PlanFrozen
     */
    public function ensurePlan(Project $project, User $actor): ProjectPlan
    {
        $this->assertEditable($project);

        $existing = $this->forProject($project);
        if ($existing !== null) {
            return $existing;
        }

        try {
            return ProjectPlan::query()->create([
                'project_id' => $project->getProjectId(),
                'created_by' => (string) $actor->getKey(),
                'updated_by' => (string) $actor->getKey(),
            ]);
        } catch (BulkWriteException) {
            // Otra petición creó el plan a la vez: el índice único lo impide (data-model.md).
            return ProjectPlan::query()->where('project_id', $project->getProjectId())->firstOrFail();
        }
    }

    /**
     * Las líneas base solo se editan con el proyecto Activo y en Planificación (FR-001, FR-015).
     *
     * @throws ProjectNotActive
     * @throws PlanFrozen
     */
    public function assertEditable(Project $project): void
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        if ($project->current_phase !== Phase::Planning) {
            throw new PlanFrozen('La planificación solo se modifica durante la fase de Planificación.');
        }
    }

    /**
     * Escribe campos del plan con una sola actualización condicional (research R2).
     *
     * @param  array<string, mixed>  $set  Campos del documento con sus valores ya en formato de almacenamiento.
     *
     * @throws PlanLimitReached
     * @throws StalePlan
     * @throws PlanFrozen
     */
    public function commit(ProjectPlan $plan, int $version, array $set, User $actor): ProjectPlan
    {
        // Antes de mirar los topes: un plan que ya no está abierto o una versión vieja tienen prioridad sobre ellos.
        if (! $plan->isOpen()) {
            throw new PlanFrozen;
        }

        if ($plan->version !== $version) {
            throw new StalePlan;
        }

        foreach (self::LIST_LABELS as $list => $label) {
            $limit = (int) config("planning.limits.{$list}");

            if (isset($set[$list]) && count($set[$list]) > $limit) {
                throw new PlanLimitReached($label, $limit);
            }
        }

        $applied = $plan->applyAtomicUpdate(
            ['version' => $version, 'status' => PlanStatus::Open->value],
            ['$set' => $set + ['updated_by' => (string) $actor->getKey()], '$inc' => ['version' => 1]],
        );

        if (! $applied) {
            $fresh = $plan->fresh();

            throw $fresh !== null && ! $fresh->isOpen() ? new PlanFrozen : new StalePlan;
        }

        return $plan->fresh() ?? throw new StalePlan;
    }

    /**
     * Alcance listo para leer: la EDT en orden de lectura, con código, nivel y marca de paquete de trabajo, y el backlog
     * en orden de prioridad. Lo usan las specs 007 y 008 para enlazar tareas y medir el avance (contrato de la 006).
     *
     * @return array{outline: list<array{id: string, code: string, depth: int, is_work_package: bool, item: array<string, mixed>}>, backlog: list<array<string, mixed>>}
     */
    public function scopeTree(ProjectPlan $plan): array
    {
        return ['outline' => ScopeTree::outline($plan->scope_items), 'backlog' => ScopeTree::backlog($plan->scope_items)];
    }

    /**
     * Prepara una escritura del plan: comprueba que se puede editar y resuelve la versión. El primer guardado llega
     * con `version` 0 y crea el plan; con un plan ya creado, la versión debe coincidir (research R15).
     *
     * @return array{0: ProjectPlan, 1: int} El plan y la versión con la que debe escribir `commit()`.
     *
     * @throws StalePlan
     */
    public function planForWrite(Project $project, int $version, User $actor): array
    {
        $this->assertEditable($project);

        $existing = $this->forProject($project);

        if ($existing === null) {
            if ($version !== 0) {
                throw new StalePlan;
            }

            $created = $this->ensurePlan($project, $actor);

            return [$created, $created->version];
        }

        // Un plan bloqueándose o congelado no admite cambios, antes de cualquier otra regla (FR-015).
        if (! $existing->isOpen()) {
            throw new PlanFrozen;
        }

        return [$existing, $version];
    }

    /**
     * Elige el enfoque de desarrollo con su justificación (FR-001). No borra datos del otro modelo (FR-002).
     */
    public function setApproach(Project $project, int $version, DevelopmentApproach $approach, string $rationale, User $actor): ProjectPlan
    {
        [$plan, $expected] = $this->planForWrite($project, $version, $actor);
        $before = $this->approachView($plan);

        $updated = $this->commit($plan, $expected, [
            'approach' => $approach->value,
            'approach_rationale' => $rationale,
        ], $actor);

        $this->audit->record('plan.approach_set', 'project_plan', (string) $updated->getKey(), $before, $this->approachView($updated), $actor);
        $this->sync->sync($project, $actor);

        return $updated;
    }

    /**
     * @return array<string, string|null>
     */
    private function approachView(ProjectPlan $plan): array
    {
        return ['approach' => $plan->approach?->value, 'approach_rationale' => $plan->approach_rationale];
    }
}
