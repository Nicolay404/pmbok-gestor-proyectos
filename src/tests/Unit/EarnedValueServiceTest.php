<?php

use App\Enums\HealthStatus;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\EarnedValueService;
use Illuminate\Support\Carbon;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec008Collections();
});

it('devuelve null cuando el proyecto no tiene líneas base congeladas', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);

    expect(app(EarnedValueService::class)->calculate($project, Carbon::parse('2026-01-05')))->toBeNull();
});

it('calcula con exactitud los 10 indicadores EVM en un caso numérico conocido con sobrecosto y atraso', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $member = createMemberFor($project);

    $scope = planScopeItem(['name' => 'Módulo contable']);
    $actA = planActivity([
        'name' => 'Diseño e integración',
        'start' => Carbon::parse('2026-01-01'),
        'end' => Carbon::parse('2026-01-10'),
        'scope_item_id' => $scope['id'],
        'order' => 1,
    ]);
    $actB = planActivity([
        'name' => 'Pruebas integrales',
        'start' => Carbon::parse('2026-01-11'),
        'end' => Carbon::parse('2026-01-20'),
        'scope_item_id' => $scope['id'],
        'predecessor_ids' => [$actA['id']],
        'order' => 2,
    ]);

    frozenBaselinesFor($project, [$scope], [$actA, $actB], [
        planBudgetLine($actA['id'], ['description' => 'Desarrollo A', 'amount_cents' => 1_000_000]),
        planBudgetLine($actB['id'], ['description' => 'Pruebas B', 'amount_cents' => 1_000_000]),
    ]);

    $taskA = createTaskFor($project, [
        'activity_id' => $actA['id'],
        'progress' => 40,
        'assignee' => ['type' => 'team_member', 'id' => (string) $member->getKey(), 'name' => $member->name],
    ]);

    // $5,000 antes del corte (cuenta) y $2,000 después del corte (NO debe entrar en AC).
    createWorkLogFor($taskA, ['worked_on' => '2026-01-04', 'hours' => 50, 'amount_cents' => 500_000]);
    createWorkLogFor($taskA, ['worked_on' => '2026-01-08', 'hours' => 20, 'amount_cents' => 200_000]);

    $report = app(EarnedValueService::class)->calculate($project, Carbon::parse('2026-01-05'));

    expect($report)->not->toBeNull()
        ->and($report->cutOffDate)->toBe('2026-01-05')
        ->and($report->bacCents)->toBe(2_000_000)
        ->and($report->pvCents)->toBe(500_000)
        ->and($report->evCents)->toBe(400_000)
        ->and($report->acCents)->toBe(500_000)
        ->and($report->cvCents)->toBe(-100_000)
        ->and($report->svCents)->toBe(-100_000)
        ->and($report->cpi)->toBe(0.8)
        ->and($report->spi)->toBe(0.8)
        ->and($report->eacCents)->toBe(2_500_000)
        ->and($report->etcCents)->toBe(2_000_000)
        ->and($report->vacCents)->toBe(-500_000)
        ->and($report->cpiStatus)->toBe(HealthStatus::Red)
        ->and($report->spiStatus)->toBe(HealthStatus::Red)
        ->and($report->overallStatus)->toBe(HealthStatus::Red);
});

it('calcula correctamente hitos, costos sin actividad vinculada y estado verde bajo presupuesto', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $member = createMemberFor($project);

    $scope = planScopeItem(['name' => 'Portal']);
    $act = planActivity([
        'name' => 'Construcción',
        'start' => Carbon::parse('2026-02-01'),
        'end' => Carbon::parse('2026-02-10'),
        'scope_item_id' => $scope['id'],
        'order' => 1,
    ]);
    $milestone = planActivity([
        'name' => 'Salida a producción',
        'is_milestone' => true,
        'start' => Carbon::parse('2026-02-10'),
        'end' => Carbon::parse('2026-02-10'),
        'predecessor_ids' => [$act['id']],
        'order' => 2,
    ]);

    frozenBaselinesFor($project, [$scope], [$act, $milestone], [
        planBudgetLine($act['id'], ['description' => 'Equipo', 'amount_cents' => 1_000_000]),
        planBudgetLine($milestone['id'], ['description' => 'Despliegue', 'amount_cents' => 200_000]),
    ]);

    $taskAct = createTaskFor($project, ['activity_id' => $act['id'], 'progress' => 100]);
    $taskMilestone = createTaskFor($project, ['activity_id' => $milestone['id'], 'progress' => 100]);
    $unlinkedTask = createTaskFor($project, ['activity_id' => null, 'backlog_item_id' => null, 'progress' => 50]);

    createWorkLogFor($taskAct, ['worked_on' => '2026-02-09', 'hours' => 40, 'amount_cents' => 900_000]);
    createWorkLogFor($taskMilestone, ['worked_on' => '2026-02-10', 'hours' => 5, 'amount_cents' => 100_000]);
    createWorkLogFor($unlinkedTask, ['worked_on' => '2026-02-10', 'hours' => 4, 'amount_cents' => 100_000]);

    $report = app(EarnedValueService::class)->calculate($project, Carbon::parse('2026-02-10'));

    expect($report)->not->toBeNull()
        ->and($report->bacCents)->toBe(1_200_000)
        ->and($report->pvCents)->toBe(1_200_000)
        ->and($report->evCents)->toBe(1_200_000)
        ->and($report->acCents)->toBe(1_100_000)
        ->and($report->unlinkedActualCostCents)->toBe(100_000)
        ->and($report->cvCents)->toBe(100_000)
        ->and($report->svCents)->toBe(0)
        ->and($report->cpi)->toBe(1.0909)
        ->and($report->spi)->toBe(1.0)
        ->and($report->cpiStatus)->toBe(HealthStatus::Green)
        ->and($report->spiStatus)->toBe(HealthStatus::Green)
        ->and($report->overallStatus)->toBe(HealthStatus::Green);
});

it('maneja divisiones por cero sin errores antes del inicio y cuando EV es cero con costo real', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);

    $scope = planScopeItem();
    $act = planActivity([
        'name' => 'Desarrollo',
        'start' => Carbon::parse('2026-03-10'),
        'end' => Carbon::parse('2026-03-20'),
        'scope_item_id' => $scope['id'],
    ]);
    frozenBaselinesFor($project, [$scope], [$act], [
        planBudgetLine($act['id'], ['amount_cents' => 1_000_000]),
    ]);

    $service = app(EarnedValueService::class);

    // Antes del inicio y sin registros de costo: PV = 0, AC = 0.
    $before = $service->calculate($project, Carbon::parse('2026-03-01'));
    expect($before->pvCents)->toBe(0)
        ->and($before->acCents)->toBe(0)
        ->and($before->cpi)->toBeNull()
        ->and($before->spi)->toBeNull()
        ->and($before->eacCents)->toBeNull()
        ->and($before->etcCents)->toBeNull()
        ->and($before->vacCents)->toBeNull()
        ->and($before->overallStatus)->toBeNull();

    // Con AC > 0 pero EV = 0: CPI = 0.0 (Rojo), EAC/ETC/VAC deben ser null sin dividir por cero.
    $task = createTaskFor($project, ['activity_id' => $act['id'], 'progress' => 0]);
    createWorkLogFor($task, ['worked_on' => '2026-03-12', 'hours' => 10, 'amount_cents' => 100_000]);

    $zeroEv = $service->calculate($project, Carbon::parse('2026-03-15'));
    expect($zeroEv->evCents)->toBe(0)
        ->and($zeroEv->acCents)->toBe(100_000)
        ->and($zeroEv->cpi)->toBe(0.0)
        ->and($zeroEv->cpiStatus)->toBe(HealthStatus::Red)
        ->and($zeroEv->eacCents)->toBeNull()
        ->and($zeroEv->etcCents)->toBeNull()
        ->and($zeroEv->vacCents)->toBeNull();
});

it('evalúa exactamente los umbrales de semáforo predeterminados y guarda cortes auditados', function (): void {
    $service = app(EarnedValueService::class);

    expect($service->evaluateIndex(0.95))->toBe(HealthStatus::Green)
        ->and($service->evaluateIndex(1.12))->toBe(HealthStatus::Green)
        ->and($service->evaluateIndex(0.9499))->toBe(HealthStatus::Amber)
        ->and($service->evaluateIndex(0.85))->toBe(HealthStatus::Amber)
        ->and($service->evaluateIndex(0.8499))->toBe(HealthStatus::Red)
        ->and($service->evaluateIndex(null))->toBeNull();

    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $scope = planScopeItem();
    $act = planActivity(['start' => Carbon::parse('2026-01-01'), 'end' => Carbon::parse('2026-01-10'), 'scope_item_id' => $scope['id']]);
    frozenBaselinesFor($project, [$scope], [$act], [planBudgetLine($act['id'], ['amount_cents' => 1_000_000])]);

    $snapshot = $service->recordSnapshot($project, Carbon::parse('2026-01-05'), 'Corte quincenal.', $manager);

    expect($snapshot->pv_cents)->toBe(500_000)
        ->and($snapshot->note)->toBe('Corte quincenal.')
        ->and(monitoringStatuses($project)['earned_value_report'])->toBe('completed')
        ->and(AuditLog::query()->where('action', 'evm_snapshot.created')->exists())->toBeTrue();
});
