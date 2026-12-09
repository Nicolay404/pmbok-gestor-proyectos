<?php

use App\Enums\BaselineKind;
use App\Enums\BscPerspective;
use App\Enums\ChangeRequestStatus;
use App\Enums\DeliveryStatus;
use App\Enums\HealthStatus;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Enums\PlanStatus;
use App\Enums\RiskStatus;
use App\Enums\TaskStatus;
use App\Models\ChangeRequest;
use App\Models\DeliveryItem;
use App\Models\EvmSnapshot;
use App\Models\Incident;
use App\Models\KpiSnapshot;
use App\Models\LessonLearned;
use App\Models\PlanBaseline;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\Risk;
use App\Models\SponsorSatisfaction;
use App\Models\Stakeholder;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\BalancedScorecardService;
use App\Services\EarnedValueService;
use App\Services\KpiSettingsService;
use Illuminate\Support\Carbon;
use MongoDB\BSON\UTCDateTime;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec010Collections();
});

function buildCompleteMonitoringProject(User $manager): array
{
    $project = Project::factory()->managedBy($manager)->create([
        'name' => 'Sistema ERP Académico',
        'current_phase' => Phase::MonitoringControl->value,
        'planned_start' => Carbon::parse('2026-01-01'),
        'planned_end' => Carbon::parse('2026-12-31'),
    ]);

    $scopeItemId = 'wp-1';
    $scopeItem2Id = 'wp-2';
    $act1Id = 'act-1';
    $act2Id = 'act-2';
    $milestone1Id = 'ms-1';
    $milestone2Id = 'ms-2';

    $activities = [
        [
            'id' => $act1Id,
            'name' => 'Módulo núcleo',
            'scope_item_id' => $scopeItemId,
            'start' => new UTCDateTime(Carbon::parse('2026-01-01')->startOfDay()),
            'end' => new UTCDateTime(Carbon::parse('2026-01-10')->startOfDay()),
            'is_milestone' => false,
            'order' => 1,
            'predecessor_ids' => [],
        ],
        [
            'id' => $act2Id,
            'name' => 'Integraciones',
            'scope_item_id' => $scopeItem2Id,
            'start' => new UTCDateTime(Carbon::parse('2026-01-11')->startOfDay()),
            'end' => new UTCDateTime(Carbon::parse('2026-01-20')->startOfDay()),
            'is_milestone' => false,
            'order' => 2,
            'predecessor_ids' => [$act1Id],
        ],
        [
            'id' => $milestone1Id,
            'name' => 'Hito 1: Entrega núcleo',
            'scope_item_id' => $scopeItemId,
            'start' => new UTCDateTime(Carbon::parse('2026-01-10')->startOfDay()),
            'end' => new UTCDateTime(Carbon::parse('2026-01-10')->startOfDay()),
            'is_milestone' => true,
            'order' => 3,
            'predecessor_ids' => [$act1Id],
        ],
        [
            'id' => $milestone2Id,
            'name' => 'Hito 2: Paso a producción',
            'scope_item_id' => $scopeItem2Id,
            'start' => new UTCDateTime(Carbon::parse('2026-01-20')->startOfDay()),
            'end' => new UTCDateTime(Carbon::parse('2026-01-20')->startOfDay()),
            'is_milestone' => true,
            'order' => 4,
            'predecessor_ids' => [$act2Id],
        ],
    ];

    $scopeItems = [
        ['id' => $scopeItemId, 'parent_id' => null, 'kind' => 'wbs', 'code' => '1.1', 'name' => 'Paquete 1', 'position' => 1],
        ['id' => $scopeItem2Id, 'parent_id' => null, 'kind' => 'wbs', 'code' => '1.2', 'name' => 'Paquete 2', 'position' => 2],
    ];

    $budgetLines = [
        ['id' => 'bl-1', 'activity_id' => $act1Id, 'name' => 'Desarrollo núcleo', 'category' => 'personal', 'amount_cents' => 100_000],
        ['id' => 'bl-2', 'activity_id' => $act2Id, 'name' => 'Desarrollo integraciones', 'category' => 'personal', 'amount_cents' => 100_000],
    ];

    ProjectPlan::query()->create([
        'project_id' => $project->getProjectId(),
        'scope_items' => $scopeItems,
        'activities' => $activities,
        'budget_lines' => $budgetLines,
        'status' => PlanStatus::Frozen->value,
        'version' => 1,
        'baseline_version' => 1,
    ]);

    PlanBaseline::query()->create([
        'project_id' => $project->getProjectId(),
        'kind' => BaselineKind::Scope->value,
        'version' => 1,
        'snapshot' => ['items' => $scopeItems],
    ]);
    PlanBaseline::query()->create([
        'project_id' => $project->getProjectId(),
        'kind' => BaselineKind::Schedule->value,
        'version' => 1,
        'snapshot' => ['activities' => $activities],
    ]);
    PlanBaseline::query()->create([
        'project_id' => $project->getProjectId(),
        'kind' => BaselineKind::Cost->value,
        'version' => 1,
        'snapshot' => ['lines' => $budgetLines, 'total_cents' => 200_000],
    ]);

    // Equipo: 3 miembros ingresados en enero; 1 causa baja en enero -> promedio (3 + 2) / 2 = 2.5 -> rotación 1 / 2.5 = 40 %
    $member1 = TeamMember::query()->create([
        'project_id' => $project->getProjectId(),
        'name' => 'Ana Dev',
        'role' => 'Desarrolladora',
        'allocation' => 100,
        'joined_on' => Carbon::parse('2026-01-01'),
        'left_on' => null,
    ]);
    $member2 = TeamMember::query()->create([
        'project_id' => $project->getProjectId(),
        'name' => 'Luis QA',
        'role' => 'QA',
        'allocation' => 100,
        'joined_on' => Carbon::parse('2026-01-01'),
        'left_on' => null,
    ]);
    TeamMember::query()->create([
        'project_id' => $project->getProjectId(),
        'name' => 'Carlos Ex',
        'role' => 'Backend',
        'allocation' => 100,
        'joined_on' => Carbon::parse('2026-01-01'),
        'left_on' => Carbon::parse('2026-01-12'),
    ]);

    // Tareas y costos reales a fecha de corte 2026-01-15:
    // act1: PV=100_000, progress=100% -> EV=100_000, AC=80_000
    // act2 (10 días, 5 transcurridos 11..15): PV=50_000, progress=50% -> EV=50_000, AC=45_000
    // Totales: BAC=200_000, PV=150_000, EV=150_000, AC=125_000 -> CPI=1.20, SPI=1.00, CV=25_000 -> CV%=16.67%, EAC=166_667 -> EAC/BAC=83.33%
    $task1 = Task::query()->create([
        'project_id' => $project->getProjectId(),
        'name' => 'Construir núcleo',
        'status' => TaskStatus::Done->value,
        'progress' => 100,
        'activity_id' => $act1Id,
        'assignee' => ['type' => 'team_member', 'id' => (string) $member1->getKey(), 'name' => $member1->name],
    ]);
    $task2 = Task::query()->create([
        'project_id' => $project->getProjectId(),
        'name' => 'Conectar APIs',
        'status' => TaskStatus::InProgress->value,
        'progress' => 50,
        'activity_id' => $act2Id,
        'assignee' => ['type' => 'team_member', 'id' => (string) $member2->getKey(), 'name' => $member2->name],
    ]);
    Task::query()->create([
        'project_id' => $project->getProjectId(),
        'name' => 'Validar hito 1',
        'status' => TaskStatus::Done->value,
        'progress' => 100,
        'activity_id' => $milestone1Id,
        'assignee' => ['type' => 'team_member', 'id' => (string) $member1->getKey(), 'name' => $member1->name],
    ]);
    Task::query()->create([
        'project_id' => $project->getProjectId(),
        'name' => 'Validar hito 2',
        'status' => TaskStatus::InProgress->value,
        'progress' => 20,
        'activity_id' => $milestone2Id,
        'assignee' => ['type' => 'team_member', 'id' => (string) $member2->getKey(), 'name' => $member2->name],
    ]);

    WorkLog::query()->create([
        'project_id' => $project->getProjectId(),
        'task_id' => (string) $task1->getKey(),
        'member' => ['id' => (string) $member1->getKey(), 'name' => $member1->name],
        'worked_on' => Carbon::parse('2026-01-08'),
        'hours' => 40.0,
        'amount_cents' => 80_000,
    ]);
    WorkLog::query()->create([
        'project_id' => $project->getProjectId(),
        'task_id' => (string) $task2->getKey(),
        'member' => ['id' => (string) $member2->getKey(), 'name' => $member2->name],
        'worked_on' => Carbon::parse('2026-01-14'),
        'hours' => 20.0,
        'amount_cents' => 45_000,
    ]);

    // Entregables: 1 de 2 aceptado (50 %)
    DeliveryItem::query()->create([
        'project_id' => $project->getProjectId(),
        'scope_item_id' => $scopeItemId,
        'status' => DeliveryStatus::Accepted->value,
        'history' => [
            ['id' => 'ev-1', 'kind' => 'rejected', 'on' => '2026-01-09', 'by' => (string) $manager->getKey(), 'stakeholder' => ['id' => 'st-1', 'name' => 'Sponsor'], 'reason' => 'Ajuste'],
            ['id' => 'ev-2', 'kind' => 'accepted', 'on' => '2026-01-10', 'by' => (string) $manager->getKey(), 'stakeholder' => ['id' => 'st-1', 'name' => 'Sponsor'], 'reason' => null],
        ],
    ]);

    // Incidentes: 1 abierto, 1 resuelto
    Incident::query()->create([
        'project_id' => $project->getProjectId(),
        'title' => 'Error de sincronización',
        'priority' => IncidentPriority::High->value,
        'status' => IncidentStatus::Open->value,
        'assignee' => ['type' => 'team_member', 'id' => (string) $member1->getKey(), 'name' => $member1->name],
        'reported_on' => Carbon::parse('2026-01-12'),
    ]);
    Incident::query()->create([
        'project_id' => $project->getProjectId(),
        'title' => 'Bug menor resuelto',
        'priority' => IncidentPriority::Low->value,
        'status' => IncidentStatus::Resolved->value,
        'assignee' => ['type' => 'team_member', 'id' => (string) $member2->getKey(), 'name' => $member2->name],
        'reported_on' => Carbon::parse('2026-01-05'),
        'resolved_on' => Carbon::parse('2026-01-07'),
        'resolution' => 'Corregido',
    ]);

    // Cambios: 2 aprobados, 1 rechazado
    foreach ([
        ['SC-001', 1, ChangeRequestStatus::Approved->value, '2026-01-09'],
        ['SC-002', 2, ChangeRequestStatus::Approved->value, '2026-01-12'],
        ['SC-003', 3, ChangeRequestStatus::Rejected->value, '2026-01-13'],
    ] as [$code, $seq, $status, $decidedOn]) {
        ChangeRequest::query()->create([
            'project_id' => $project->getProjectId(),
            'sequence' => $seq,
            'code' => $code,
            'title' => "Cambio {$code}",
            'description' => 'Descripción',
            'justification' => 'Justificación',
            'affected_baselines' => ['scope'],
            'impact' => ['scope' => 'Bajo', 'schedule' => '0 días', 'cost' => '$0'],
            'proposed_changes' => [],
            'status' => $status,
            'decision' => ['decided_on' => $decidedOn],
        ]);
    }

    // Riesgos: 1 alto abierto, 1 alto cerrado
    Risk::query()->create([
        'project_id' => $project->getProjectId(),
        'title' => 'Dependencia de proveedor',
        'category_name' => 'Técnico',
        'probability' => 4,
        'impact' => 5,
        'severity' => 20,
        'status' => RiskStatus::Identified->value,
    ]);
    Risk::query()->create([
        'project_id' => $project->getProjectId(),
        'title' => 'Riesgo cerrado',
        'category_name' => 'Técnico',
        'probability' => 4,
        'impact' => 4,
        'severity' => 16,
        'status' => RiskStatus::Closed->value,
    ]);

    // Lecciones aprendidas: 3
    for ($i = 1; $i <= 3; $i++) {
        LessonLearned::query()->create([
            'project_id' => $project->getProjectId(),
            'title' => "Lección {$i}",
            'domain' => PerformanceDomain::Measurement->value,
            'phase' => Phase::MonitoringControl->value,
            'category' => LessonCategory::Positive->value,
            'situation' => 'Situación',
            'recommendation' => 'Recomendación',
            'recorded_on' => Carbon::parse("2026-01-0{$i}"),
        ]);
    }

    // Sponsor y evaluaciones: promedio (5 + 4) / 2 = 4.5
    $stakeholder = Stakeholder::query()->create([
        'project_id' => $project->getProjectId(),
        'name' => 'Dra. Elena Sponsor',
        'role' => 'Sponsor ejecutivo',
        'power' => 5,
        'interest' => 5,
        'status' => 'active',
    ]);
    SponsorSatisfaction::factory()->forProject($project, $stakeholder, $manager)->create([
        'score' => 5,
        'evaluated_on' => Carbon::parse('2026-01-08'),
        'context' => 'Hito 1',
    ]);
    SponsorSatisfaction::factory()->forProject($project, $stakeholder, $manager)->create([
        'score' => 4,
        'evaluated_on' => Carbon::parse('2026-01-14'),
        'context' => 'Revisión sprint',
    ]);

    // Capacitación: 16h + 8h = 24h entre 2 miembros activos = 12.0 h/miembro
    TrainingRecord::factory()->forProject($project, $member1, $manager)->create([
        'hours' => 16.0,
        'trained_on' => Carbon::parse('2026-01-06'),
    ]);
    TrainingRecord::factory()->forProject($project, $member2, $manager)->create([
        'hours' => 8.0,
        'trained_on' => Carbon::parse('2026-01-11'),
    ]);

    // Cortes históricos previos para tendencia (EVM snapshot + KPI snapshot)
    EvmSnapshot::query()->create([
        'project_id' => $project->getProjectId(),
        'cut_off_date' => Carbon::parse('2026-01-08'),
        'bac_cents' => 200_000,
        'pv_cents' => 80_000,
        'ev_cents' => 75_000,
        'ac_cents' => 70_000,
        'cv_cents' => 5_000,
        'sv_cents' => -5_000,
        'cpi' => 1.0714,
        'spi' => 0.9375,
        'eac_cents' => 186_667,
        'etc_cents' => 116_667,
        'vac_cents' => 13_333,
        'recorded_by' => (string) $manager->getKey(),
    ]);
    KpiSnapshot::factory()->forProject($project, $manager)->create([
        'cut_off_date' => Carbon::parse('2026-01-08'),
        'metrics' => [
            'cpi' => 1.0714,
            'budget_deviation' => 6.67,
            'eac_vs_bac' => 93.33,
            'accepted_deliverables' => 0.0,
            'sponsor_satisfaction' => 5.0,
            'client_incidents' => 0,
            'spi' => 0.9375,
            'milestones_completed' => 0.0,
            'changes_ratio' => 0,
            'high_open_risks' => 1,
            'lessons_learned' => 2,
            'team_training' => 8.0,
            'team_rotation' => 0.0,
        ],
        'health_score' => 82.0,
    ]);

    return [$project, $stakeholder, $member1];
}

it('calcula con exactitud matemática los 13 KPIs de las 4 perspectivas coincidiendo con EarnedValueService', function (): void {
    $manager = User::factory()->manager()->create();
    [$project] = buildCompleteMonitoringProject($manager);

    $cutOff = Carbon::parse('2026-01-15');
    $evm = app(EarnedValueService::class)->calculate($project, $cutOff);
    $report = app(BalancedScorecardService::class)->forProject($project, ['corte' => '2026-01-15']);

    expect($evm)->not->toBeNull()
        ->and($report->allMetrics)->toHaveCount(13)
        ->and($report->metricsFor(BscPerspective::Financial))->toHaveCount(3)
        ->and($report->metricsFor(BscPerspective::ClientStakeholders))->toHaveCount(3)
        ->and($report->metricsFor(BscPerspective::InternalProcesses))->toHaveCount(4)
        ->and($report->metricsFor(BscPerspective::LearningGrowth))->toHaveCount(3);

    // Financiera (exacta contra EVM de spec 008)
    expect($report->allMetrics['cpi']->value)->toBe($evm->cpi)
        ->and($report->allMetrics['cpi']->status)->toBe(HealthStatus::Green)
        ->and($report->allMetrics['budget_deviation']->value)->toBe(16.67)
        ->and($report->allMetrics['budget_deviation']->status)->toBe(HealthStatus::Green)
        ->and($report->allMetrics['eac_vs_bac']->value)->toBe(83.33)
        ->and($report->allMetrics['eac_vs_bac']->status)->toBe(HealthStatus::Green);

    // Cliente e interesados
    expect($report->allMetrics['accepted_deliverables']->value)->toBe(50.0)
        ->and($report->allMetrics['accepted_deliverables']->status)->toBe(HealthStatus::Red)
        ->and($report->allMetrics['sponsor_satisfaction']->value)->toBe(4.5)
        ->and($report->allMetrics['sponsor_satisfaction']->status)->toBe(HealthStatus::Green)
        ->and($report->allMetrics['client_incidents']->value)->toBe(1.0)
        ->and($report->allMetrics['client_incidents']->status)->toBe(HealthStatus::Green)
        ->and($report->allMetrics['client_incidents']->auxiliary['client_rejections'])->toBe(1);

    // Procesos internos
    expect($report->allMetrics['spi']->value)->toBe($evm->spi)
        ->and($report->allMetrics['spi']->status)->toBe(HealthStatus::Green)
        ->and($report->allMetrics['milestones_completed']->value)->toBe(50.0)
        ->and($report->allMetrics['milestones_completed']->status)->toBe(HealthStatus::Red)
        ->and($report->allMetrics['changes_ratio']->value)->toBe(2.0)
        ->and($report->allMetrics['changes_ratio']->auxiliary['rejected'])->toBe(1)
        ->and($report->allMetrics['high_open_risks']->value)->toBe(1.0)
        ->and($report->allMetrics['high_open_risks']->status)->toBe(HealthStatus::Green);

    // Aprendizaje y crecimiento
    expect($report->allMetrics['lessons_learned']->value)->toBe(3.0)
        ->and($report->allMetrics['lessons_learned']->status)->toBe(HealthStatus::Amber)
        ->and($report->allMetrics['team_training']->value)->toBe(12.0)
        ->and($report->allMetrics['team_training']->status)->toBe(HealthStatus::Green)
        ->and($report->allMetrics['team_rotation']->value)->toBe(40.0)
        ->and($report->allMetrics['team_rotation']->status)->toBe(HealthStatus::Red);

    // Tendencia histórica fusionada (corte 2026-01-08 + punto actual 2026-01-15)
    expect($report->allMetrics['cpi']->trend)->toHaveCount(2)
        ->and($report->allMetrics['cpi']->trend[0]['date'])->toBe('2026-01-08')
        ->and($report->allMetrics['cpi']->trend[1]['date'])->toBe('2026-01-15')
        ->and($report->allMetrics['cpi']->trendDirection())->toBe('improving')
        ->and($report->healthScore)->toBeGreaterThan(0.0)
        ->and($report->healthScore)->toBeLessThanOrEqual(100.0);
});

it('maneja proyectos sin líneas base ni registros devolviendo Sin datos sin división por cero', function (): void {
    $manager = User::factory()->manager()->create();
    $project = Project::factory()->managedBy($manager)->create([
        'current_phase' => Phase::Initiation->value,
    ]);

    $report = app(BalancedScorecardService::class)->forProject($project);

    expect($report->allMetrics['cpi']->value)->toBeNull()
        ->and($report->allMetrics['cpi']->status)->toBeNull()
        ->and($report->allMetrics['cpi']->formattedValue)->toBe('Sin datos')
        ->and($report->allMetrics['budget_deviation']->value)->toBeNull()
        ->and($report->allMetrics['eac_vs_bac']->value)->toBeNull()
        ->and($report->allMetrics['spi']->value)->toBeNull()
        ->and($report->allMetrics['accepted_deliverables']->value)->toBeNull()
        ->and($report->allMetrics['sponsor_satisfaction']->value)->toBeNull()
        ->and($report->allMetrics['milestones_completed']->value)->toBeNull()
        ->and($report->allMetrics['team_training']->value)->toBeNull()
        ->and($report->allMetrics['team_rotation']->value)->toBeNull()
        ->and($report->allMetrics['client_incidents']->value)->toBe(0.0)
        ->and($report->healthScore)->toBeGreaterThan(0.0);
});

it('refleja de inmediato en los semáforos un cambio de umbrales configurado por el Superadmin', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create();
    [$project] = buildCompleteMonitoringProject($manager);

    $service = app(BalancedScorecardService::class);
    expect($service->forProject($project, ['corte' => '2026-01-15'])->allMetrics['cpi']->status)->toBe(HealthStatus::Green);

    app(KpiSettingsService::class)->updateAll(
        kpis: ['cpi' => ['target' => 1.30, 'green_threshold' => 1.25, 'amber_threshold' => 1.15]],
        operational: null,
        actor: $superadmin,
    );

    expect($service->forProject($project, ['corte' => '2026-01-15'])->allMetrics['cpi']->status)->toBe(HealthStatus::Amber);
});
