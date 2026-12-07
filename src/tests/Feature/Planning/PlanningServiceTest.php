<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Exceptions\Phases\ProjectNotActive;
use App\Exceptions\Planning\PlanFrozen;
use App\Exceptions\Planning\PlanLimitReached;
use App\Exceptions\Planning\StalePlan;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\PlanningService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();

    $this->service = app(PlanningService::class);
    $this->manager = User::factory()->manager()->create();
    $this->project = planningProject($this->manager);
});

it('crea el plan abierto en el primer guardado y no lo duplica', function (): void {
    expect($this->service->forProject($this->project))->toBeNull();

    $plan = $this->service->ensurePlan($this->project, $this->manager);
    $again = $this->service->ensurePlan($this->project, $this->manager);

    expect($plan->version)->toBe(1)
        ->and($plan->status->value)->toBe('open')
        ->and($plan->baseline_version)->toBe(0)
        ->and($plan->created_by)->toBe((string) $this->manager->getKey())
        ->and($again->getKey())->toEqual($plan->getKey())
        ->and(ProjectPlan::query()->count())->toBe(1);
});

it('escribe con la versión vigente e incrementa ProjectPlan.version', function (): void {
    $plan = createPlanFor($this->project);

    $updated = $this->service->commit($plan, 1, ['approach_rationale' => 'Alcance estable'], $this->manager);

    expect($updated->version)->toBe(2)
        ->and($updated->approach_rationale)->toBe('Alcance estable')
        ->and($updated->updated_by)->toBe((string) $this->manager->getKey());
});

it('rechaza una versión desactualizada sin cambiar nada', function (): void {
    $plan = createPlanFor($this->project, ['version' => 3]);

    expect(fn () => $this->service->commit($plan, 2, ['approach_rationale' => 'Tarde'], $this->manager))
        ->toThrow(StalePlan::class);

    expect($plan->fresh()->approach_rationale)->toBeNull()
        ->and($plan->fresh()->version)->toBe(3);
});

it('rechaza escribir si el plan está bloqueándose o congelado', function (string $status): void {
    $plan = createPlanFor($this->project, ['status' => $status, 'freezing_at' => now()]);

    expect(fn () => $this->service->commit($plan, 1, ['approach_rationale' => 'No'], $this->manager))
        ->toThrow(PlanFrozen::class);

    expect($plan->fresh()->approach_rationale)->toBeNull();
})->with(['freezing', 'frozen']);

it('rechaza superar los topes de elementos de config planning.limits', function (): void {
    config(['planning.limits.scope_items' => 1, 'planning.limits.activities' => 1, 'planning.limits.budget_lines' => 1]);
    $plan = createPlanFor($this->project);

    expect(fn () => $this->service->commit($plan, 1, ['scope_items' => [planScopeItem(), planScopeItem()]], $this->manager))
        ->toThrow(PlanLimitReached::class)
        ->and(fn () => $this->service->commit($plan, 1, ['activities' => [planActivity(), planActivity()]], $this->manager))
        ->toThrow(PlanLimitReached::class)
        ->and(fn () => $this->service->commit($plan, 1, ['budget_lines' => [planBudgetLine('a'), planBudgetLine('a')]], $this->manager))
        ->toThrow(PlanLimitReached::class);

    $this->service->commit($plan, 1, ['scope_items' => [planScopeItem()]], $this->manager);
    expect($plan->fresh()->version)->toBe(2);
});

it('rechaza editar si el proyecto no está Activo o no está en Planificación', function (): void {
    $paused = planningProject($this->manager, [], ProjectStatus::Paused);
    $execution = Project::factory()->managedBy($this->manager)->inPhase(Phase::Execution)->create();

    expect(fn () => $this->service->assertEditable($paused))->toThrow(ProjectNotActive::class)
        ->and(fn () => $this->service->assertEditable($execution))->toThrow(PlanFrozen::class);

    $this->service->assertEditable($this->project);
    expect(true)->toBeTrue();
});

it('al leer el plan corrige un bloqueo viejo sin aprobación', function (): void {
    $plan = createPlanFor($this->project, ['status' => 'freezing', 'freezing_at' => now()->subMinutes(10)]);

    $read = $this->service->forProject($this->project);

    expect($read->getKey())->toEqual($plan->getKey())
        ->and($read->status->value)->toBe('open')
        ->and($read->freezing_at)->toBeNull();
});
