<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Communication;
use App\Models\PlanBaseline;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\QualityCriterion;
use App\Models\RaciAssignment;
use App\Models\Risk;
use App\Models\Stakeholder;
use App\Models\TeamMember;
use App\Services\RaciService;
use Database\Seeders\DemoProjectSeeder;
use Database\Seeders\PlanningDemoSeeder;
use Database\Seeders\UserSeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    (new UserSeeder)->run();
    seedProjectCatalogs();
    (new DemoProjectSeeder)->run();
});

function demoProject(string $name): Project
{
    return Project::query()->where('name', $name)->firstOrFail();
}

it('deja con las líneas base congeladas a cada proyecto que pasó de Planificación (FR-028, SC-006)', function (): void {
    $passed = Project::all()->filter(fn (Project $project): bool => Phase::Planning->isBefore($project->current_phase));

    expect($passed)->toHaveCount(4);

    foreach ($passed as $project) {
        $plan = ProjectPlan::query()->where('project_id', (string) $project->getKey())->firstOrFail();
        $transition = collect($project->phase_transitions)->firstWhere('from_phase', 'planning');
        $stakeholderIds = Stakeholder::query()->where('project_id', (string) $project->getKey())->get()->map(fn ($s): string => (string) $s->getKey())->all();

        expect($plan->status->value)->toBe('frozen')
            ->and($plan->baseline_version)->toBe(1)
            ->and($plan->approach)->not->toBeNull()
            ->and(count($plan->scope_items))->toBeGreaterThanOrEqual(4)
            ->and(count($plan->activities))->toBeGreaterThanOrEqual(5)
            ->and(count($plan->budget_lines))->toBeGreaterThanOrEqual(4)
            ->and(PlanBaseline::query()->where('project_id', (string) $project->getKey())->count())->toBe(3)
            ->and($transition['approver']['stakeholder_id'])->toBeIn($stakeholderIds)
            ->and($plan->frozen_by_transition_id)->toBe($transition['id']);

        foreach ($project->deliverablesFor(Phase::Planning) as $deliverable) {
            expect($deliverable['status'])->toBe('completed');
        }
    }
});

it('el proyecto que está en Planificación queda con un plan parcial y sin líneas base', function (): void {
    $project = demoProject('App móvil de biblioteca');
    $plan = ProjectPlan::query()->where('project_id', (string) $project->getKey())->firstOrFail();

    expect($project->current_phase)->toBe(Phase::Planning)
        ->and($project->status)->toBe(ProjectStatus::Paused)
        ->and($plan->status->value)->toBe('open')
        ->and($plan->approach)->not->toBeNull()
        ->and($plan->scope_statement['included'])->not->toBeNull()
        ->and(count($plan->scope_items))->toBeGreaterThanOrEqual(1)
        ->and(count($plan->activities))->toBeGreaterThanOrEqual(1)
        ->and($plan->budget_lines)->toBe([])
        ->and($plan->baseline_version)->toBe(0)
        ->and(PlanBaseline::query()->where('project_id', (string) $project->getKey())->count())->toBe(0)
        ->and(planningStatuses($project)['development_approach'])->toBe('completed')
        ->and(planningStatuses($project)['cost_baseline'])->toBe('pending');
});

it('el proyecto en Inicio no tiene plan todavía', function (): void {
    expect(ProjectPlan::query()->where('project_id', (string) demoProject('Portal de matrículas en línea')->getKey())->exists())->toBeFalse();
});

it('los proyectos que pasaron de Planificación quedan con equipo, RACI completa, riesgos de varios niveles, comunicaciones y criterios (FR-028)', function (): void {
    foreach (['Sistema de tutorías académicas', 'Migración del ERP financiero', 'Repositorio de tesis digitales'] as $name) {
        $project = demoProject($name);
        $id = (string) $project->getKey();

        expect(TeamMember::query()->where('project_id', $id)->count())->toBeGreaterThanOrEqual(3)
            ->and(app(RaciService::class)->matrix($project)['complete'])->toBeTrue()
            ->and(Risk::query()->where('project_id', $id)->get()->pluck('level.value')->unique()->count())->toBeGreaterThanOrEqual(3)
            ->and(Communication::query()->where('project_id', $id)->count())->toBeGreaterThanOrEqual(2)
            ->and(QualityCriterion::query()->where('project_id', $id)->count())->toBeGreaterThanOrEqual(2);

        foreach ($project->deliverablesFor(Phase::Planning) as $deliverable) {
            expect($deliverable['status'])->toBe('completed');
        }
    }
});

it('el proyecto en Planificación queda con registros parciales: equipo y un riesgo, sin RACI completa ni comunicaciones', function (): void {
    $project = demoProject('App móvil de biblioteca');
    $id = (string) $project->getKey();

    expect(TeamMember::query()->where('project_id', $id)->count())->toBeGreaterThanOrEqual(2)
        ->and(Risk::query()->where('project_id', $id)->count())->toBeGreaterThanOrEqual(1)
        ->and(Communication::query()->where('project_id', $id)->count())->toBe(0)
        ->and(app(RaciService::class)->matrix($project)['complete'])->toBeFalse()
        ->and(planningStatuses($project)['risk_register'])->toBe('completed')
        ->and(planningStatuses($project)['raci_matrix'])->toBe('pending')
        ->and(planningStatuses($project)['communications_plan'])->toBe('pending');
});

it('PlanningDemoSeeder añade los registros a una base sembrada con la parte P1 y no duplica nada', function (): void {
    $before = [TeamMember::query()->count(), RaciAssignment::query()->count(), Risk::query()->count(), Communication::query()->count(), QualityCriterion::query()->count()];

    // Simula una base sembrada con la parte P1: hay planes pero ningún registro.
    foreach ([TeamMember::class, RaciAssignment::class, Risk::class, Communication::class, QualityCriterion::class] as $model) {
        $model::query()->delete();
    }

    (new PlanningDemoSeeder)->run();
    (new PlanningDemoSeeder)->run();

    expect([TeamMember::query()->count(), RaciAssignment::query()->count(), Risk::query()->count(), Communication::query()->count(), QualityCriterion::query()->count()])->toBe($before);
});

it('PlanningDemoSeeder completa proyectos ya sembrados sin duplicar nada (R13)', function (): void {
    // Simula una base sembrada antes de la spec 006.
    ProjectPlan::query()->delete();
    PlanBaseline::query()->delete();

    (new PlanningDemoSeeder)->run();
    (new PlanningDemoSeeder)->run();

    expect(ProjectPlan::query()->count())->toBe(5)
        ->and(ProjectPlan::query()->where('status', 'frozen')->count())->toBe(4)
        ->and(ProjectPlan::query()->where('status', 'open')->count())->toBe(1)
        ->and(PlanBaseline::query()->count())->toBe(12);

    $closed = demoProject('Repositorio de tesis digitales');
    $plan = ProjectPlan::query()->where('project_id', (string) $closed->getKey())->firstOrFail();
    $transition = collect($closed->phase_transitions)->firstWhere('from_phase', 'planning');
    expect($plan->frozen_by_transition_id)->toBe($transition['id']);
});
