<?php

namespace App\Services;

use App\Enums\BaselineKind;
use App\Enums\Phase;
use App\Enums\PlanStatus;
use App\Exceptions\Monitoring\BaselineNotFrozen;
use App\Exceptions\Planning\PlanFreezing;
use App\Exceptions\Planning\StalePlan;
use App\Models\PlanBaseline;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\Monitoring\BaselineChangeApplier;
use App\Services\Planning\BudgetSummary;
use App\Services\Planning\ScopeTree;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection as MongoCollection;
use Throwable;

/**
 * Líneas base del proyecto (spec 006, research R3 y R4, ADR-006): congelación en tres pasos (bloquear, aprobar con el
 * motor, finalizar), versiones de solo anexado y reconciliación de lo que quedó a medias.
 */
class BaselineService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ?BaselineChangeApplier $changeApplier = null,
    ) {}

    /**
     * Versión vigente de una línea base, o null si el proyecto aún no la tiene.
     */
    public function current(Project $project, BaselineKind $kind): ?PlanBaseline
    {
        return PlanBaseline::query()
            ->where('project_id', $project->getProjectId())
            ->where('kind', $kind->value)
            ->orderByDesc('version')
            ->first();
    }

    /**
     * Todas las versiones de una línea base, de la más reciente a la más antigua.
     *
     * @return Collection<int, PlanBaseline>
     */
    public function history(Project $project, BaselineKind $kind): Collection
    {
        return PlanBaseline::query()
            ->where('project_id', $project->getProjectId())
            ->where('kind', $kind->value)
            ->orderByDesc('version')
            ->get()
            ->values();
    }

    /**
     * Ejecuta la aprobación favorable del paso de Planificación y congela las líneas base en el mismo acto.
     *
     * @param  Closure(): Project  $approve  Registra la aprobación con el motor de fases y devuelve el proyecto actualizado.
     *
     * @throws PlanFreezing si otra petición está congelando.
     * @throws StalePlan si el plan cambió justo antes de bloquearlo.
     */
    public function freezeWith(Project $project, User $actor, Closure $approve): Project
    {
        $this->reconcile($project);
        $plan = ProjectPlan::query()->where('project_id', $project->getProjectId())->first();

        if ($plan === null || $plan->isFrozen()) {
            return $approve();
        }

        if (! $plan->isOpen()) {
            throw new PlanFreezing;
        }

        $locked = $plan->applyAtomicUpdate(
            ['version' => $plan->version, 'status' => PlanStatus::Open->value],
            ['$set' => ['status' => PlanStatus::Freezing->value, 'freezing_at' => new UTCDateTime(now())]],
        );

        if (! $locked) {
            $current = $plan->fresh();

            throw $current !== null && $current->status === PlanStatus::Freezing ? new PlanFreezing : new StalePlan;
        }

        try {
            $result = $approve();
        } catch (Throwable $exception) {
            $this->release($plan);

            throw $exception;
        }

        $transition = $this->advanceFromPlanning($result);

        if ($transition === null) {
            $this->release($plan);

            return $result;
        }

        $this->finalize($plan->fresh() ?? $plan, $transition, $actor);

        return $result;
    }

    /**
     * Corrige un bloqueo a medias: finaliza si el motor ya aprobó, libera si el bloqueo venció sin aprobación.
     */
    public function reconcile(Project $project): void
    {
        $plan = ProjectPlan::query()
            ->where('project_id', $project->getProjectId())
            ->where('status', PlanStatus::Freezing->value)
            ->first();

        if ($plan === null) {
            return;
        }

        $fresh = $project->fresh() ?? $project;
        $lockedAt = $plan->freezing_at;
        $transition = $this->advanceFromPlanning($fresh, $lockedAt?->copy()->subSecond());

        if ($transition !== null) {
            $recorder = isset($transition['recorded_by']) ? User::query()->find((string) $transition['recorded_by']) : null;
            $this->finalize($plan, $transition, $recorder);

            return;
        }

        $expired = $lockedAt === null || $lockedAt->lt(now()->subSeconds((int) config('planning.freeze_lock_seconds')));
        if ($expired) {
            $this->release($plan);
        }
    }

    /**
     * Crea la versión `n + 1` de una línea base a partir de una solicitud de cambio aprobada y aplica
     * el cambio al plan vivo con escritura condicional por versión (spec 008, ADR-006).
     *
     * @param  array<string, mixed>  $changes
     *
     * @throws BaselineNotFrozen
     * @throws StalePlan
     */
    public function applyApprovedChange(Project $project, BaselineKind $kind, array $changes, string $changeRequestId, User $by): PlanBaseline
    {
        $this->reconcile($project);
        $plan = ProjectPlan::query()->where('project_id', $project->getProjectId())->first();

        if ($plan === null || ! $plan->isFrozen()) {
            throw new BaselineNotFrozen;
        }

        $sourceMeta = is_array($changes['source_meta'] ?? null) ? $changes['source_meta'] : [];
        $applier = $this->changeApplier ?? new BaselineChangeApplier;
        $updatedFields = $applier->apply($plan, $kind, $changes);

        $currentBaseline = $this->current($project, $kind);
        $previousVersion = $currentBaseline !== null ? $currentBaseline->version : 0;
        $nextVersion = $previousVersion + 1;

        $applied = $plan->applyAtomicUpdate(
            ['version' => $plan->version, 'status' => PlanStatus::Frozen->value],
            [
                '$set' => array_merge($updatedFields, [
                    'baseline_version' => max($plan->baseline_version, $nextVersion),
                    'updated_by' => (string) $by->getKey(),
                ]),
                '$inc' => ['version' => 1],
            ],
        );

        if (! $applied) {
            throw new StalePlan;
        }

        $freshPlan = $plan->fresh() ?? $plan;
        $source = array_merge($sourceMeta, [
            'type' => 'change_request',
            'change_request_id' => $changeRequestId,
        ]);

        $newBaseline = PlanBaseline::query()->create([
            'project_id' => $project->getProjectId(),
            'kind' => $kind->value,
            'version' => $nextVersion,
            'snapshot' => $this->snapshot($freshPlan, $kind),
            'source' => $source,
            'frozen_by' => (string) $by->getKey(),
            'frozen_at' => now(),
        ]);

        $this->audit->record(
            'baseline.version_created',
            'plan_baseline',
            (string) $newBaseline->getKey(),
            ['kind' => $kind->value, 'version' => $previousVersion],
            ['kind' => $kind->value, 'version' => $nextVersion, 'change_request_id' => $changeRequestId],
            $by,
        );

        return $newBaseline;
    }

    /**
     * Inserta las versiones 1 (idempotente) y pasa el plan de `freezing` a `frozen`.
     *
     * @param  array<string, mixed>  $transition
     */
    private function finalize(ProjectPlan $plan, array $transition, ?User $actor): void
    {
        $source = [
            'type' => 'phase_approval',
            'transition_id' => $transition['id'],
            'approved_on' => $transition['approved_on'] ?? null,
            'approver' => $transition['approver'] ?? null,
        ];

        foreach (BaselineKind::cases() as $kind) {
            $this->insertVersionOne($plan, $kind, $source, $actor);
        }

        $applied = $plan->applyAtomicUpdate(
            ['status' => PlanStatus::Freezing->value],
            ['$set' => [
                'status' => PlanStatus::Frozen->value,
                'baseline_version' => 1,
                'frozen_at' => new UTCDateTime(now()),
                'frozen_by_transition_id' => $transition['id'],
                'freezing_at' => null,
            ]],
        );

        if ($applied) {
            $this->audit->record(
                'baseline.frozen',
                'project_plan',
                (string) $plan->getKey(),
                ['status' => PlanStatus::Open->value, 'baseline_version' => 0],
                ['status' => PlanStatus::Frozen->value, 'baseline_version' => 1, 'transition_id' => $transition['id']],
                $actor,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $source
     */
    private function insertVersionOne(ProjectPlan $plan, BaselineKind $kind, array $source, ?User $actor): void
    {
        $now = new UTCDateTime(now());
        $document = [
            'project_id' => $plan->getProjectId(),
            'kind' => $kind->value,
            'version' => 1,
            'snapshot' => $this->snapshot($plan, $kind),
            'source' => $source,
            'frozen_by' => $actor !== null ? (string) $actor->getKey() : null,
            'frozen_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        PlanBaseline::raw(static fn (MongoCollection $collection) => $collection->updateOne(
            ['project_id' => $plan->getProjectId(), 'kind' => $kind->value, 'version' => 1],
            ['$setOnInsert' => $document],
            ['upsert' => true],
        ));
    }

    /**
     * Copia congelada de cada línea base (data-model.md, `plan_baselines.snapshot`).
     *
     * @return array<string, mixed>
     */
    private function snapshot(ProjectPlan $plan, BaselineKind $kind): array
    {
        return match ($kind) {
            BaselineKind::Scope => [
                'approach' => $plan->approach?->value,
                'approach_rationale' => $plan->approach_rationale,
                'scope_statement' => $plan->scope_statement,
                'items' => $this->scopeItemsWithCodes($plan),
            ],
            BaselineKind::Schedule => ['activities' => $plan->activities],
            BaselineKind::Cost => [
                'lines' => $plan->budget_lines,
                'total_cents' => (new BudgetSummary($plan->budget_lines, null))->total(),
            ],
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function scopeItemsWithCodes(ProjectPlan $plan): array
    {
        $codes = ScopeTree::codes($plan->scope_items);

        return array_map(static function (array $item) use ($codes): array {
            $item['code'] = $codes[$item['id']] ?? null;

            return $item;
        }, $plan->scope_items);
    }

    /**
     * Último paso favorable de Planificación a la fase siguiente, registrado a partir de `$since` si se indica.
     *
     * @return array<string, mixed>|null
     */
    private function advanceFromPlanning(Project $project, ?Carbon $since = null): ?array
    {
        foreach (array_reverse($project->phase_transitions ?? []) as $transition) {
            if (($transition['type'] ?? null) !== 'advance' || ($transition['from_phase'] ?? null) !== Phase::Planning->value) {
                continue;
            }

            $recordedAt = Project::toCarbon($transition['recorded_at'] ?? null);

            if ($since === null || ($recordedAt !== null && $recordedAt->gte($since))) {
                return $transition;
            }
        }

        return null;
    }

    private function release(ProjectPlan $plan): void
    {
        $plan->applyAtomicUpdate(
            ['status' => PlanStatus::Freezing->value],
            ['$set' => ['status' => PlanStatus::Open->value, 'freezing_at' => null]],
        );
    }
}
