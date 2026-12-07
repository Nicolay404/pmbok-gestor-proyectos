<?php

use App\Data\ApprovalData;
use App\Enums\BaselineKind;
use App\Enums\Phase;
use App\Exceptions\Phases\MandatoryDeliverablesPending;
use App\Exceptions\Planning\PlanFreezing;
use App\Exceptions\Planning\PlanFrozen;
use App\Models\AuditLog;
use App\Models\PlanBaseline;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\BaselineService;
use App\Services\PhaseEngine;
use App\Services\PlanningService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();

    $this->service = app(BaselineService::class);
    $this->manager = User::factory()->manager()->create();
    $this->approver = createStakeholderFor(planningProject($this->manager), ['name' => 'María Torres', 'role' => 'Sponsor']);
    $this->ready = array_fill_keys(
        ['development_approach', 'scope_wbs', 'schedule', 'cost_baseline', 'raci_matrix', 'risk_register', 'communications_plan', 'quality_criteria'],
        'completed',
    );
});

/**
 * Cierre que registra la aprobación favorable con el motor, como lo hace PhaseApprovalService.
 */
function approveWithEngine(Project $project, User $manager, object $approver): Closure
{
    return fn () => app(PhaseEngine::class)->recordApproval(
        $project,
        $project->version,
        new ApprovalData(true, $approver->name, $approver->role, now()->startOfDay(), 'Aprobado', stakeholderId: (string) $approver->getKey()),
        $manager,
    );
}

it('congela las tres líneas base como versión 1 con la aprobación de origen (FR-014)', function (): void {
    $project = planningProject($this->manager, $this->ready);
    completePlanFor($project, $this->manager);

    $result = $this->service->freezeWith($project, $this->manager, approveWithEngine($project, $this->manager, $this->approver));

    $plan = ProjectPlan::query()->where('project_id', $project->getKey())->firstOrFail();
    $transition = $result->phase_transitions[0];

    expect($result->current_phase)->toBe(Phase::Execution)
        ->and($plan->status->value)->toBe('frozen')
        ->and($plan->baseline_version)->toBe(1)
        ->and($plan->frozen_at)->not->toBeNull()
        ->and($plan->frozen_by_transition_id)->toBe($transition['id'])
        ->and(PlanBaseline::query()->where('project_id', $project->getKey())->count())->toBe(3);

    foreach (BaselineKind::cases() as $kind) {
        $baseline = $this->service->current($project, $kind);
        expect($baseline->version)->toBe(1)
            ->and($baseline->source['type'])->toBe('phase_approval')
            ->and($baseline->source['transition_id'])->toBe($transition['id'])
            ->and($baseline->source['approver']['name'])->toBe('María Torres')
            ->and($baseline->frozen_by)->toBe((string) $this->manager->getKey());
    }

    $cost = $this->service->current($project, BaselineKind::Cost);
    $schedule = $this->service->current($project, BaselineKind::Schedule);
    $scope = $this->service->current($project, BaselineKind::Scope);
    expect($cost->snapshot['total_cents'])->toBe(500_000)
        ->and($cost->snapshot['lines'])->toHaveCount(1)
        ->and($schedule->snapshot['activities'])->toHaveCount(2)
        ->and($scope->snapshot['items'][0]['code'])->toBe('1')
        ->and($scope->snapshot['approach'])->toBe('predictive');

    $entry = AuditLog::query()->where('action', 'baseline.frozen')->firstOrFail();
    expect($entry->after['baseline_version'])->toBe(1);
});

it('si el motor rechaza, devuelve el plan a abierto y relanza la excepción', function (): void {
    $project = planningProject($this->manager); // obligatorios pendientes
    $plan = completePlanFor($project, $this->manager);

    expect(fn () => $this->service->freezeWith($project, $this->manager, approveWithEngine($project, $this->manager, $this->approver)))
        ->toThrow(MandatoryDeliverablesPending::class);

    $fresh = $plan->fresh();
    expect($fresh->status->value)->toBe('open')
        ->and($fresh->freezing_at)->toBeNull()
        ->and($fresh->baseline_version)->toBe(0)
        ->and(PlanBaseline::query()->count())->toBe(0)
        ->and($project->fresh()->current_phase)->toBe(Phase::Planning);
});

it('no duplica las versiones al reconciliar dos veces', function (): void {
    $project = planningProject($this->manager, $this->ready);
    $plan = completePlanFor($project, $this->manager);
    $plan->update(['status' => 'freezing', 'freezing_at' => now()->subMinute()]);
    approveWithEngine($project, $this->manager, $this->approver)();

    $this->service->reconcile($project->fresh());
    $this->service->reconcile($project->fresh());

    expect($plan->fresh()->status->value)->toBe('frozen')
        ->and(PlanBaseline::query()->count())->toBe(3)
        ->and(AuditLog::query()->where('action', 'baseline.frozen')->count())->toBe(1);
});

it('reconcilia un bloqueo según el estado del proyecto', function (): void {
    // 1. Bloqueo viejo sin aprobación: se libera.
    $viejo = planningProject($this->manager, $this->ready);
    $planViejo = completePlanFor($viejo, $this->manager);
    $planViejo->update(['status' => 'freezing', 'freezing_at' => now()->subSeconds(config('planning.freeze_lock_seconds') + 30)]);
    $this->service->reconcile($viejo);
    expect($planViejo->fresh()->status->value)->toBe('open');

    // 2. Bloqueo reciente sin aprobación: no se toca.
    $reciente = planningProject($this->manager, $this->ready);
    $planReciente = completePlanFor($reciente, $this->manager);
    $planReciente->update(['status' => 'freezing', 'freezing_at' => now()]);
    $this->service->reconcile($reciente);
    expect($planReciente->fresh()->status->value)->toBe('freezing');

    // 3. Bloqueo con la aprobación ya registrada: se finaliza.
    $aprobado = planningProject($this->manager, $this->ready);
    $planAprobado = completePlanFor($aprobado, $this->manager);
    $planAprobado->update(['status' => 'freezing', 'freezing_at' => now()->subMinute()]);
    approveWithEngine($aprobado, $this->manager, $this->approver)();
    $this->service->reconcile($aprobado->fresh());
    expect($planAprobado->fresh()->status->value)->toBe('frozen')
        ->and($planAprobado->fresh()->baseline_version)->toBe(1);
});

it('rechaza escribir el plan mientras se está congelando', function (): void {
    $project = planningProject($this->manager, $this->ready);
    $plan = completePlanFor($project, $this->manager);
    $plan->update(['status' => 'freezing', 'freezing_at' => now()]);

    expect(fn () => app(PlanningService::class)->commit($plan->fresh(), $plan->version, ['approach_rationale' => 'Tarde'], $this->manager))
        ->toThrow(PlanFrozen::class);
});

it('rechaza aprobar con un bloqueo reciente de otra petición', function (): void {
    $project = planningProject($this->manager, $this->ready);
    $plan = completePlanFor($project, $this->manager);
    $plan->update(['status' => 'freezing', 'freezing_at' => now()]);

    expect(fn () => $this->service->freezeWith($project, $this->manager, approveWithEngine($project, $this->manager, $this->approver)))
        ->toThrow(PlanFreezing::class);

    expect($project->fresh()->current_phase)->toBe(Phase::Planning);
});

it('no congela de nuevo un plan ya congelado y deja pasar la aprobación', function (): void {
    $project = planningProject($this->manager, $this->ready);
    completePlanFor($project, $this->manager);
    $this->service->freezeWith($project, $this->manager, approveWithEngine($project, $this->manager, $this->approver));

    // Retroceso del Superadmin y nueva aprobación favorable.
    $superadmin = User::factory()->superadmin()->create();
    $back = app(PhaseEngine::class)->retreat($project->fresh(), $project->fresh()->version, 'Revisar alcance', $superadmin);
    $this->service->freezeWith($back, $this->manager, approveWithEngine($back, $this->manager, $this->approver));

    expect(PlanBaseline::query()->count())->toBe(3)
        ->and(AuditLog::query()->where('action', 'baseline.frozen')->count())->toBe(1);
});

it('sin plan en Planificación, la aprobación sigue el flujo normal sin congelar nada', function (): void {
    $project = planningProject($this->manager, $this->ready);

    $result = $this->service->freezeWith($project, $this->manager, approveWithEngine($project, $this->manager, $this->approver));

    expect($result->current_phase)->toBe(Phase::Execution)
        ->and(PlanBaseline::query()->count())->toBe(0);
});

it('devuelve la versión vigente y el historial de cada línea base', function (): void {
    $project = planningProject($this->manager, $this->ready);
    completePlanFor($project, $this->manager);
    $this->service->freezeWith($project, $this->manager, approveWithEngine($project, $this->manager, $this->approver));

    expect($this->service->current($project, BaselineKind::Cost)->version)->toBe(1)
        ->and($this->service->history($project, BaselineKind::Cost))->toHaveCount(1)
        ->and($this->service->current(planningProject($this->manager), BaselineKind::Scope))->toBeNull();
});
