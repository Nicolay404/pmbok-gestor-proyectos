<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Incident;
use App\Models\IncidentDeclaration;
use App\Models\PlanBaseline;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\ProjectPlan;
use App\Models\Stakeholder;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Planning\ScopeTree;
use App\Services\ProjectService;
use Database\Factories\ProjectFactory;
use Database\Seeders\DeliverableTemplateSeeder;
use Database\Seeders\ProjectStatusSeeder;
use MongoDB\BSON\ObjectId;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Unit');

/*
| Ayudas de la spec 003: catálogos sembrados y proyectos creados con el servicio real.
*/

function seedProjectCatalogs(): void
{
    (new DeliverableTemplateSeeder)->run();
    (new ProjectStatusSeeder)->run();
}

/**
 * @param  array<string, mixed>  $overrides
 */
function createProjectFor(User $manager, array $overrides = [], ?User $superadmin = null): Project
{
    $superadmin ??= User::factory()->superadmin()->create();

    return app(ProjectService::class)->create(array_merge([
        'name' => 'Proyecto de prueba',
        'description' => 'Descripción de prueba',
        'planned_start' => now()->toDateString(),
        'planned_end' => now()->addMonths(3)->toDateString(),
        'manager_id' => (string) $manager->getKey(),
    ], $overrides), $superadmin);
}

/*
| Ayudas de la spec 004: interesados y actas creados directamente con sus fábricas.
*/

/**
 * @param  array<string, mixed>  $overrides
 */
function createStakeholderFor(Project $project, array $overrides = []): Stakeholder
{
    return Stakeholder::factory()->forProject($project)->create($overrides);
}

/**
 * Acta completa y aprobada por el sponsor indicado, con su decisión en el historial.
 */
function approvedCharterFor(Project $project, Stakeholder $sponsor): ProjectCharter
{
    return ProjectCharter::factory()->forProject($project)->approvedBy($sponsor)->create();
}

/**
 * Proyecto con los tres entregables de Inicio de la plantilla en el estado indicado.
 */
function initiationProject(User $manager, string $status = 'pending', Phase $phase = Phase::Initiation, ProjectStatus $projectStatus = ProjectStatus::Active): Project
{
    return Project::factory()->managedBy($manager)->inPhase($phase)->withStatus($projectStatus)->withDeliverables([
        ProjectFactory::deliverable(Phase::Initiation, true, $status, ['key' => 'project_charter', 'name' => 'Acta de constitución']),
        ProjectFactory::deliverable(Phase::Initiation, true, $status, ['key' => 'stakeholder_register', 'name' => 'Registro de interesados']),
        ProjectFactory::deliverable(Phase::Initiation, true, $status, ['key' => 'sponsor_approval', 'name' => 'Aprobación del sponsor']),
    ])->create();
}

/**
 * Estado de cada entregable del proyecto por su clave.
 *
 * @return array<string, string>
 */
function initiationStatuses(Project $project): array
{
    return collect($project->fresh()->deliverables)->mapWithKeys(
        fn (array $item): array => [$item['key'] => $item['status']],
    )->all();
}

/*
| Ayudas de la spec 006: proyectos en Planificación, planes y sus elementos.
*/

/**
 * Proyecto en Planificación con los 8 entregables de la plantilla con sus claves, pendientes salvo los indicados.
 *
 * @param  array<string, string>  $statuses  Estado por clave de entregable ('completed' o 'pending').
 */
function planningProject(User $manager, array $statuses = [], ProjectStatus $status = ProjectStatus::Active): Project
{
    $names = [
        'development_approach' => 'Enfoque de desarrollo',
        'scope_wbs' => 'Alcance y EDT o backlog',
        'schedule' => 'Cronograma con hitos',
        'cost_baseline' => 'Presupuesto y línea base de costos',
        'raci_matrix' => 'Matriz RACI',
        'risk_register' => 'Registro de riesgos',
        'communications_plan' => 'Plan de comunicaciones',
        'quality_criteria' => 'Criterios de calidad y de aceptación',
    ];

    $deliverables = [];
    $order = 0;
    foreach ($names as $key => $name) {
        $deliverables[] = ProjectFactory::deliverable(Phase::Planning, true, $statuses[$key] ?? 'pending', [
            'key' => $key,
            'name' => $name,
            'order' => ++$order,
        ]);
    }

    return Project::factory()->managedBy($manager)->inPhase(Phase::Planning)->withStatus($status)->withDeliverables($deliverables)->create();
}

/**
 * Estado de cada entregable de Planificación por su clave.
 *
 * @return array<string, string>
 */
function planningStatuses(Project $project): array
{
    return collect($project->fresh()->deliverablesFor(Phase::Planning))->mapWithKeys(
        fn (array $item): array => [$item['key'] => $item['status']],
    )->all();
}

/**
 * @param  array<string, mixed>  $overrides
 */
function planScopeItem(array $overrides = []): array
{
    return array_merge([
        'id' => (string) new ObjectId,
        'kind' => 'wbs',
        'parent_id' => null,
        'position' => 1,
        'name' => 'Elemento de alcance',
        'description' => null,
        'acceptance_criterion' => null,
        'estimate' => null,
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function planActivity(array $overrides = []): array
{
    $start = $overrides['start'] ?? now()->addDays(7)->startOfDay();

    return array_merge([
        'id' => (string) new ObjectId,
        'name' => 'Actividad',
        'is_milestone' => false,
        'start' => $start,
        'end' => $start->copy()->addDays(9),
        'scope_item_id' => null,
        'predecessor_ids' => [],
        'order' => 1,
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function planBudgetLine(string $activityId, array $overrides = []): array
{
    return array_merge([
        'id' => (string) new ObjectId,
        'activity_id' => $activityId,
        'category' => 'personnel',
        'description' => 'Equipo de desarrollo',
        'amount_cents' => 500_000,
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function createPlanFor(Project $project, array $overrides = []): ProjectPlan
{
    return ProjectPlan::factory()->forProject($project)->create($overrides);
}

/**
 * Plan abierto y completo para las 4 claves de la parte P1: enfoque, declaración, un paquete de trabajo,
 * una actividad, un hito y una partida.
 */
function completePlanFor(Project $project, User $manager): ProjectPlan
{
    $item = planScopeItem(['name' => 'Plataforma web']);
    $activity = planActivity(['name' => 'Construcción', 'scope_item_id' => $item['id'], 'order' => 1]);
    $milestone = planActivity([
        'name' => 'Entrega del MVP',
        'is_milestone' => true,
        'start' => $activity['end']->copy(),
        'end' => $activity['end']->copy(),
        'predecessor_ids' => [$activity['id']],
        'order' => 2,
    ]);

    return createPlanFor($project, [
        'approach' => 'predictive',
        'approach_rationale' => 'Alcance estable y bien conocido.',
        'scope_statement' => ['included' => 'Portal web de matrículas.', 'excluded' => 'Aplicación móvil.'],
        'scope_items' => [$item],
        'activities' => [$activity, $milestone],
        'budget_lines' => [planBudgetLine($activity['id'])],
        'created_by' => (string) $manager->getKey(),
        'updated_by' => (string) $manager->getKey(),
    ]);
}

/*
| Ayudas de la spec 007: proyecto en Ejecución, plan congelado, tareas y registros de trabajo.
*/

/**
 * @param  array<string, string>  $statuses  Estado por clave de entregable ('completed' o 'pending').
 */
function executionProject(User $manager, array $statuses = [], ProjectStatus $status = ProjectStatus::Active, Phase $phase = Phase::Execution): Project
{
    $names = [
        'task_board' => 'Tareas con responsable y avance',
        'actuals_log' => 'Registro de horas y costos reales',
        'issue_log' => 'Registro de incidentes',
        'client_acceptance' => 'Entregables con aceptación del cliente',
    ];

    $deliverables = [];
    $order = 0;
    foreach ($names as $key => $name) {
        $deliverables[] = ProjectFactory::deliverable(Phase::Execution, true, $statuses[$key] ?? 'pending', [
            'key' => $key,
            'name' => $name,
            'order' => ++$order,
        ]);
    }

    return Project::factory()->managedBy($manager)->inPhase($phase)->withStatus($status)->withDeliverables($deliverables)->create();
}

/**
 * Estado de cada entregable de Ejecución por su clave.
 *
 * @return array<string, string>
 */
function executionStatuses(Project $project): array
{
    return collect($project->fresh()->deliverablesFor(Phase::Execution))->mapWithKeys(
        fn (array $item): array => [$item['key'] => $item['status']],
    )->all();
}

/**
 * Plan congelado e híbrido: un paquete de trabajo (con la actividad "Construcción"), un elemento de backlog,
 * una actividad sin alcance y un hito. Los ids son estables y se leen de `scope_items` y `activities`.
 */
function executionPlanFor(Project $project): ProjectPlan
{
    $package = planScopeItem(['name' => 'Plataforma web', 'position' => 1]);
    $story = planScopeItem(['kind' => 'backlog', 'name' => 'Consultar horarios', 'position' => 1, 'acceptance_criterion' => 'Muestra los horarios del día.']);
    $build = planActivity(['name' => 'Construcción', 'scope_item_id' => $package['id'], 'order' => 1]);
    $loose = planActivity(['name' => 'Capacitación', 'order' => 2]);
    $milestone = planActivity([
        'name' => 'Entrega del MVP',
        'is_milestone' => true,
        'start' => $build['end']->copy(),
        'end' => $build['end']->copy(),
        'predecessor_ids' => [$build['id']],
        'order' => 3,
    ]);

    return ProjectPlan::factory()->forProject($project)->frozen()->create([
        'approach' => 'hybrid',
        'approach_rationale' => 'Núcleo estable y mejoras iterativas.',
        'scope_statement' => ['included' => 'Portal de tutorías.', 'excluded' => 'Aplicación móvil.'],
        'scope_items' => [$package, $story],
        'activities' => [$build, $loose, $milestone],
        'budget_lines' => [planBudgetLine($build['id'])],
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function createMemberFor(Project $project, array $overrides = []): TeamMember
{
    return TeamMember::factory()->forProject($project)->create($overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function createTaskFor(Project $project, array $overrides = []): Task
{
    return Task::factory()->forProject($project)->create($overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function createWorkLogFor(Task $task, array $overrides = []): WorkLog
{
    return WorkLog::factory()->forTask($task)->create($overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function createIncidentFor(Project $project, array $overrides = []): Incident
{
    return Incident::factory()->forProject($project)->create($overrides);
}

function declareNoIncidentsFor(Project $project, User $by): IncidentDeclaration
{
    return IncidentDeclaration::query()->create([
        'project_id' => $project->getProjectId(),
        'declared_by' => (string) $by->getKey(),
        'declared_at' => now(),
    ]);
}

/*
| Ayudas de la spec 008: proyectos en Seguimiento y control y líneas base congeladas listas para EVM y cambios.
*/

/**
 * Proyecto en Seguimiento y control con los 3 entregables obligatorios de la plantilla.
 *
 * @param  array<string, string>  $statuses
 */
function monitoringProject(User $manager, array $statuses = [], ProjectStatus $status = ProjectStatus::Active, Phase $phase = Phase::MonitoringControl): Project
{
    $names = [
        'earned_value_report' => 'Informe de valor ganado',
        'change_log' => 'Registro de solicitudes de cambio',
        'risk_followup' => 'Seguimiento de riesgos y lecciones',
    ];

    $deliverables = [];
    $order = 0;
    foreach ($names as $key => $name) {
        $deliverables[] = ProjectFactory::deliverable(Phase::MonitoringControl, true, $statuses[$key] ?? 'pending', [
            'key' => $key,
            'name' => $name,
            'order' => ++$order,
        ]);
    }

    return Project::factory()->managedBy($manager)->inPhase($phase)->withStatus($status)->withDeliverables($deliverables)->create();
}

/**
 * Estado de cada entregable de Seguimiento y control por su clave.
 *
 * @return array<string, string>
 */
function monitoringStatuses(Project $project): array
{
    return collect($project->fresh()->deliverablesFor(Phase::MonitoringControl))->mapWithKeys(
        fn (array $item): array => [$item['key'] => $item['status']],
    )->all();
}

/**
 * Crea un plan congelado con sus 3 líneas base v1 (`scope`, `schedule`, `cost`) usando fechas y montos exactos.
 *
 * @param  list<array<string, mixed>>  $scopeItems
 * @param  list<array<string, mixed>>  $activities
 * @param  list<array<string, mixed>>  $budgetLines
 */
function frozenBaselinesFor(Project $project, array $scopeItems, array $activities, array $budgetLines, string $approach = 'predictive'): ProjectPlan
{
    $storedActivities = ProjectPlan::storeActivities($activities);
    $plan = ProjectPlan::factory()->forProject($project)->frozen()->create([
        'approach' => $approach,
        'approach_rationale' => 'Enfoque de prueba para seguimiento y control.',
        'scope_statement' => ['included' => 'Alcance base.', 'excluded' => 'Exclusiones base.'],
        'scope_items' => $scopeItems,
        'activities' => $storedActivities,
        'budget_lines' => $budgetLines,
        'baseline_version' => 1,
    ]);

    $totalCents = array_sum(array_map(static fn (array $line): int => (int) $line['amount_cents'], $budgetLines));
    $source = ['type' => 'phase_approval', 'transition_id' => 't-plan', 'approved_on' => now()->toDateString(), 'approver' => ['name' => 'Sponsor', 'role' => 'Patrocinador']];
    $codes = ScopeTree::codes($scopeItems);
    $codedItems = array_map(static fn (array $item): array => $item + ['code' => $codes[$item['id']] ?? null], $scopeItems);

    foreach ([
        'scope' => ['approach' => $approach, 'approach_rationale' => $plan->approach_rationale, 'scope_statement' => $plan->scope_statement, 'items' => $codedItems],
        'schedule' => ['activities' => $storedActivities],
        'cost' => ['lines' => $budgetLines, 'total_cents' => $totalCents],
    ] as $kind => $snapshot) {
        PlanBaseline::query()->create([
            'project_id' => $project->getProjectId(),
            'kind' => $kind,
            'version' => 1,
            'snapshot' => $snapshot,
            'source' => $source,
            'frozen_by' => $project->getProjectManagerId(),
            'frozen_at' => now(),
        ]);
    }

    return $plan;
}

/**
 * Proyecto en Cierre con los 3 entregables obligatorios de la plantilla (spec 009).
 *
 * @param  array<string, string>  $statuses
 */
function closingProject(User $manager, array $statuses = [], ProjectStatus $status = ProjectStatus::Active, Phase $phase = Phase::Closing): Project
{
    $names = [
        'formal_acceptance' => 'Aceptación formal de los entregables',
        'final_report' => 'Informe final',
        'lessons_learned' => 'Lecciones aprendidas',
    ];

    $deliverables = [];
    $order = 0;
    foreach ($names as $key => $name) {
        $deliverables[] = ProjectFactory::deliverable(Phase::Closing, true, $statuses[$key] ?? 'pending', [
            'key' => $key,
            'name' => $name,
            'order' => ++$order,
        ]);
    }

    return Project::factory()->managedBy($manager)->inPhase($phase)->withStatus($status)->withDeliverables($deliverables)->create();
}

/**
 * Estado de cada entregable de Cierre por su clave.
 *
 * @return array<string, string>
 */
function closingStatuses(Project $project): array
{
    return collect($project->fresh()->deliverablesFor(Phase::Closing))->mapWithKeys(
        fn (array $item): array => [$item['key'] => $item['status']],
    )->all();
}
