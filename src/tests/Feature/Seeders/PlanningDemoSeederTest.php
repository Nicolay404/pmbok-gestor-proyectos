<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\PlanBaseline;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\Stakeholder;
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

    expect($passed)->toHaveCount(3);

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

it('PlanningDemoSeeder completa proyectos ya sembrados sin duplicar nada (R13)', function (): void {
    // Simula una base sembrada antes de la spec 006.
    ProjectPlan::query()->delete();
    PlanBaseline::query()->delete();

    (new PlanningDemoSeeder)->run();
    (new PlanningDemoSeeder)->run();

    expect(ProjectPlan::query()->count())->toBe(4)
        ->and(ProjectPlan::query()->where('status', 'frozen')->count())->toBe(3)
        ->and(ProjectPlan::query()->where('status', 'open')->count())->toBe(1)
        ->and(PlanBaseline::query()->count())->toBe(9);

    $closed = demoProject('Repositorio de tesis digitales');
    $plan = ProjectPlan::query()->where('project_id', (string) $closed->getKey())->firstOrFail();
    $transition = collect($closed->phase_transitions)->firstWhere('from_phase', 'planning');
    expect($plan->frozen_by_transition_id)->toBe($transition['id']);
});
