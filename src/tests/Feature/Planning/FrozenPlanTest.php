<?php

use App\Enums\Phase;
use App\Models\PlanBaseline;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\PhaseEngine;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->superadmin = User::factory()->superadmin()->create();
    $this->project = planningProject($this->manager, array_fill_keys(
        ['development_approach', 'scope_wbs', 'schedule', 'cost_baseline', 'raci_matrix', 'risk_register', 'communications_plan', 'quality_criteria'],
        'completed',
    ));
    $this->plan = completePlanFor($this->project, $this->manager);
    $this->approver = createStakeholderFor($this->project, ['name' => 'María Torres', 'role' => 'Sponsor']);
});

/**
 * Registra la aprobación favorable del paso de Planificación por HTTP.
 */
function freezePlan($test): void
{
    $test->actingAs($test->manager)->post(route('phases.approve', $test->project), [
        'version' => $test->project->fresh()->version,
        'decision' => 'approved',
        'stakeholder_id' => (string) $test->approver->getKey(),
        'approved_on' => now()->toDateString(),
        'comment' => 'Planificación aprobada.',
    ])->assertRedirect(route('projects.phase', [$test->project, 'execution']));
}

/**
 * Todas las peticiones de escritura de las líneas base: enfoque, alcance, cronograma y presupuesto.
 *
 * @return array<string, array{0: string, 1: string, 2: array<string, mixed>}>
 */
function baselineWrites(Project $project, ProjectPlan $plan): array
{
    $item = $plan->scope_items[0]['id'];
    $activity = $plan->activities[0]['id'];
    $line = $plan->budget_lines[0]['id'];
    $start = now()->addDays(40)->toDateString();

    return [
        'enfoque' => ['put', route('planning.approach', $project), ['version' => 1, 'approach' => 'agile', 'approach_rationale' => 'Cambio']],
        'declaración' => ['put', route('scope.statement', $project), ['version' => 1, 'included' => 'Cambio']],
        'alta de elemento' => ['post', route('scope.items.store', $project), ['version' => 1, 'kind' => 'wbs', 'name' => 'Nuevo']],
        'edición de elemento' => ['put', route('scope.items.update', [$project, $item]), ['version' => 1, 'name' => 'Cambio']],
        'movimiento de elemento' => ['post', route('scope.items.move', [$project, $item]), ['version' => 1, 'direction' => 'down']],
        'baja de elemento' => ['delete', route('scope.items.destroy', [$project, $item]), ['version' => 1]],
        'alta de actividad' => ['post', route('schedule.activities.store', $project), ['version' => 1, 'name' => 'Nueva', 'is_milestone' => '0', 'start' => $start, 'end' => $start]],
        'edición de actividad' => ['put', route('schedule.activities.update', [$project, $activity]), ['version' => 1, 'name' => 'Cambio', 'is_milestone' => '0', 'start' => $start, 'end' => $start]],
        'baja de actividad' => ['delete', route('schedule.activities.destroy', [$project, $activity]), ['version' => 1]],
        'alta de partida' => ['post', route('budget.lines.store', $project), ['version' => 1, 'activity_id' => $activity, 'category' => 'other', 'description' => 'Nueva', 'amount' => '100']],
        'edición de partida' => ['put', route('budget.lines.update', [$project, $line]), ['version' => 1, 'activity_id' => $activity, 'category' => 'other', 'description' => 'Cambio', 'amount' => '100']],
        'baja de partida' => ['delete', route('budget.lines.destroy', [$project, $line]), ['version' => 1]],
    ];
}

it('rechaza toda escritura directa una vez congeladas las líneas base, ya en Ejecución (FR-015, SC-002)', function (): void {
    freezePlan($this);
    $frozen = ProjectPlan::query()->firstOrFail()->toArray();

    foreach (baselineWrites($this->project, $this->plan->fresh()) as $label => [$method, $url, $data]) {
        $this->actingAs($this->manager)->{$method}($url, $data)->assertForbidden();
    }

    $after = ProjectPlan::query()->firstOrFail()->toArray();
    expect($after['scope_items'])->toEqual($frozen['scope_items'])
        ->and($after['activities'])->toEqual($frozen['activities'])
        ->and($after['budget_lines'])->toEqual($frozen['budget_lines'])
        ->and($after['version'])->toEqual($frozen['version']);
});

it('el retroceso del Superadmin a Planificación no descongela: todo se rechaza con el mensaje de congelación (FR-015)', function (): void {
    freezePlan($this);
    app(PhaseEngine::class)->retreat($this->project->fresh(), $this->project->fresh()->version, 'Revisar el alcance.', $this->superadmin);
    expect($this->project->fresh()->current_phase)->toBe(Phase::Planning);
    $before = ProjectPlan::query()->firstOrFail()->toArray();

    foreach (baselineWrites($this->project, $this->plan->fresh()) as $label => [$method, $url, $data]) {
        $data['version'] = $before['version'];
        $this->actingAs($this->manager)
            ->{$method}($url, $data)
            ->assertSessionHas('error', 'La planificación está congelada: los cambios se tramitan como solicitud de cambio.');
    }

    $after = ProjectPlan::query()->firstOrFail()->toArray();
    expect($after['scope_items'])->toEqual($before['scope_items'])
        ->and($after['activities'])->toEqual($before['activities'])
        ->and($after['budget_lines'])->toEqual($before['budget_lines'])
        ->and($after['status'])->toBe('frozen');
});

it('una nueva aprobación favorable tras el retroceso no crea otra versión', function (): void {
    freezePlan($this);
    app(PhaseEngine::class)->retreat($this->project->fresh(), $this->project->fresh()->version, 'Revisar el alcance.', $this->superadmin);

    $this->actingAs($this->manager)->post(route('phases.approve', $this->project), [
        'version' => $this->project->fresh()->version,
        'decision' => 'approved',
        'stakeholder_id' => (string) $this->approver->getKey(),
        'approved_on' => now()->toDateString(),
        'comment' => 'Aprobada de nuevo.',
    ])->assertRedirect(route('projects.phase', [$this->project, 'execution']));

    expect(PlanBaseline::query()->count())->toBe(3)
        ->and(ProjectPlan::query()->firstOrFail()->baseline_version)->toBe(1);
});

it('el gerente ajeno recibe 403 y el Superadmin solo consulta', function (): void {
    freezePlan($this);
    $other = User::factory()->manager()->create();

    $this->actingAs($other)->get(route('planning.show', $this->project))->assertForbidden();
    $this->actingAs($other)->get(route('baselines.index', $this->project))->assertForbidden();

    $this->actingAs($this->superadmin)->get(route('planning.show', $this->project))->assertOk()->assertSee('Congeladas');
    $this->actingAs($this->superadmin)->get(route('baselines.index', $this->project))->assertOk();
    $this->actingAs($this->superadmin)->put(route('scope.statement', $this->project), ['version' => 1, 'included' => 'x'])->assertForbidden();
});

it('muestra el estado congelado en el resumen, el alcance, el cronograma y el presupuesto, sin botones de edición', function (): void {
    freezePlan($this);
    app(PhaseEngine::class)->retreat($this->project->fresh(), $this->project->fresh()->version, 'Revisar el alcance.', $this->superadmin);

    foreach (['planning.show', 'scope.index', 'schedule.index', 'budget.index'] as $route) {
        $this->actingAs($this->manager)
            ->get(route($route, $this->project))
            ->assertOk()
            ->assertSee('Congelada')
            ->assertSee('solicitud de cambio')
            ->assertDontSee('data-open-dialog="dlg-approach"', false)
            ->assertDontSee('data-open-dialog="dlg-scope-new', false)
            ->assertDontSee('data-open-dialog="dlg-activity-new', false)
            ->assertDontSee('data-open-dialog="dlg-line-new', false);
    }
});

it('un proyecto que pasó de Planificación antes de la spec muestra "Sin línea base registrada" y no admite ediciones', function (): void {
    $project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Execution)->create();

    $this->actingAs($this->manager)->get(route('planning.show', $project))->assertOk()->assertSee('Sin línea base registrada');
    $this->actingAs($this->manager)->get(route('baselines.index', $project))->assertOk()->assertSee('Sin línea base registrada');
    $this->actingAs($this->manager)->get(route('scope.index', $project))->assertOk();
    $this->actingAs($this->manager)->put(route('scope.statement', $project), ['version' => 0, 'included' => 'x'])->assertForbidden();
    $this->actingAs($this->manager)->post(route('scope.items.store', $project), ['version' => 0, 'kind' => 'wbs', 'name' => 'x'])->assertForbidden();
    expect(ProjectPlan::query()->where('project_id', (string) $project->getKey())->exists())->toBeFalse();
});
