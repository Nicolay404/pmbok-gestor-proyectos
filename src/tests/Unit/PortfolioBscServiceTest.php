<?php

use App\Enums\BaselineKind;
use App\Enums\Phase;
use App\Enums\PlanStatus;
use App\Enums\ProjectStatus;
use App\Models\PlanBaseline;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\ProjectPlan;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\PortfolioBscService;
use Illuminate\Support\Carbon;
use MongoDB\BSON\UTCDateTime;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec010Collections();
});

it('calcula el ranking determinista de salud y la jerarquía presupuestaria del portafolio (línea base, plan y acta)', function (): void {
    $manager1 = User::factory()->manager()->create(['name' => 'Ana Gerente']);
    $manager2 = User::factory()->manager()->create(['name' => 'Bruno Gerente']);

    // Proyecto A: saludable con línea base congelada ($1,000) y ejecutado ($400)
    $projectA = Project::factory()->managedBy($manager1)->create([
        'name' => 'Alpha Saludable',
        'current_phase' => Phase::MonitoringControl->value,
        'status' => ProjectStatus::Active->value,
        'planned_start' => Carbon::today()->subDays(20),
        'planned_end' => Carbon::today()->addDays(60),
    ]);
    $actA = 'act-a';
    $activitiesA = [[
        'id' => $actA,
        'name' => 'Desarrollo A',
        'start' => new UTCDateTime(Carbon::today()->subDays(20)->startOfDay()),
        'end' => new UTCDateTime(Carbon::today()->addDays(20)->startOfDay()),
        'is_milestone' => false,
        'order' => 1,
        'predecessor_ids' => [],
    ]];
    $linesA = [['id' => 'b-a', 'activity_id' => $actA, 'name' => 'Personal', 'category' => 'personal', 'amount_cents' => 100_000]];
    PlanBaseline::query()->create([
        'project_id' => $projectA->getProjectId(),
        'kind' => BaselineKind::Schedule->value,
        'version' => 1,
        'snapshot' => ['activities' => $activitiesA],
    ]);
    PlanBaseline::query()->create([
        'project_id' => $projectA->getProjectId(),
        'kind' => BaselineKind::Cost->value,
        'version' => 1,
        'snapshot' => ['lines' => $linesA, 'total_cents' => 100_000],
    ]);
    $taskA = Task::query()->create([
        'project_id' => $projectA->getProjectId(),
        'name' => 'Tarea A',
        'status' => 'in_progress',
        'progress' => 50,
        'activity_id' => $actA,
    ]);
    WorkLog::query()->create([
        'project_id' => $projectA->getProjectId(),
        'task_id' => (string) $taskA->getKey(),
        'worked_on' => Carbon::today()->subDays(2),
        'hours' => 10.0,
        'amount_cents' => 40_000,
    ]);

    // Proyecto B: en Planificación con plan abierto ($500) y $0 ejecutado
    $projectB = Project::factory()->managedBy($manager2)->create([
        'name' => 'Beta Planificación',
        'current_phase' => Phase::Planning->value,
        'status' => ProjectStatus::Active->value,
        'planned_start' => Carbon::today()->subDays(5),
        'planned_end' => Carbon::today()->addDays(45),
    ]);
    ProjectPlan::query()->create([
        'project_id' => $projectB->getProjectId(),
        'budget_lines' => [['id' => 'b-b', 'name' => 'Infra', 'category' => 'infra', 'amount_cents' => 50_000]],
        'status' => PlanStatus::Open->value,
        'version' => 1,
    ]);

    // Proyecto C: crítico (plazo vencido) en Inicio con presupuesto preliminar del acta ($300)
    $projectC = Project::factory()->managedBy($manager2)->create([
        'name' => 'Gamma Crítico',
        'current_phase' => Phase::Initiation->value,
        'status' => ProjectStatus::Active->value,
        'planned_start' => Carbon::today()->subDays(40),
        'planned_end' => Carbon::today()->subDays(5),
    ]);
    ProjectCharter::query()->create([
        'project_id' => $projectC->getProjectId(),
        'status' => 'draft',
        'preliminary_budget_cents' => 30_000,
    ]);

    $service = app(PortfolioBscService::class);
    $bestFirst = $service->build(['orden' => 'best_first']);
    $criticalFirst = $service->build(['orden' => 'critical_first']);

    expect($bestFirst->ranking)->toHaveCount(3)
        ->and($bestFirst->ranking[0]->rank)->toBe(1)
        ->and($bestFirst->ranking[2]->scorecard->project->name)->toBe('Gamma Crítico')
        ->and($criticalFirst->ranking[0]->scorecard->project->name)->toBe('Gamma Crítico');

    // Presupuesto total: 100_000 + 50_000 + 30_000 = 180_000; ejecutado = 40_000; ejecución = 22.2 %
    expect($bestFirst->budgetSummary['planned_total_cents'])->toBe(180_000)
        ->and($bestFirst->budgetSummary['executed_total_cents'])->toBe(40_000)
        ->and($bestFirst->budgetSummary['remaining_cents'])->toBe(140_000)
        ->and($bestFirst->budgetSummary['execution_percent'])->toBe(22.2)
        ->and($bestFirst->budgetSummary['baseline_count'])->toBe(1)
        ->and($bestFirst->budgetSummary['preliminary_count'])->toBe(2);

    // Filtro por gerente limita ranking y presupuesto consistentemente
    $onlyManager1 = $service->build(['gerente' => (string) $manager1->getKey()]);
    expect($onlyManager1->ranking)->toHaveCount(1)
        ->and($onlyManager1->ranking[0]->scorecard->project->name)->toBe('Alpha Saludable')
        ->and($onlyManager1->budgetSummary['planned_total_cents'])->toBe(100_000)
        ->and($onlyManager1->budgetSummary['executed_total_cents'])->toBe(40_000);
});

it('maneja un portafolio vacío devolviendo totales en cero sin errores', function (): void {
    $report = app(PortfolioBscService::class)->build();

    expect($report->ranking)->toBe([])
        ->and($report->budgetSummary['planned_total_cents'])->toBe(0)
        ->and($report->budgetSummary['executed_total_cents'])->toBe(0)
        ->and($report->budgetSummary['execution_percent'])->toBeNull();
});
