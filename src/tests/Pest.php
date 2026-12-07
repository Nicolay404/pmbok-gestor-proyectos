<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\ProjectPlan;
use App\Models\Stakeholder;
use App\Models\User;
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
