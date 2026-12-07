<?php

use App\Enums\BaselineKind;
use App\Enums\Phase;
use App\Models\PlanBaseline;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\Stakeholder;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->ready = array_fill_keys(
        ['development_approach', 'scope_wbs', 'schedule', 'cost_baseline', 'raci_matrix', 'risk_register', 'communications_plan', 'quality_criteria'],
        'completed',
    );
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function planningApproval(Project $project, Stakeholder $approver, array $overrides = []): array
{
    return array_merge([
        'version' => $project->fresh()->version,
        'decision' => 'approved',
        'stakeholder_id' => (string) $approver->getKey(),
        'approved_on' => now()->toDateString(),
        'comment' => 'Planificación aprobada por el comité.',
    ], $overrides);
}

function planOf(Project $project): ProjectPlan
{
    return ProjectPlan::query()->where('project_id', (string) $project->getKey())->firstOrFail();
}

it('con obligatorios pendientes rechaza la aprobación y lista lo que falta sin dejar el plan bloqueado (historia 5, esc. 1)', function (): void {
    $project = planningProject($this->manager);
    completePlanFor($project, $this->manager);
    $approver = createStakeholderFor($project, ['name' => 'María Torres', 'role' => 'Sponsor']);

    $this->actingAs($this->manager)
        ->from(route('projects.phase', [$project, 'planning']))
        ->post(route('phases.approve', $project), planningApproval($project, $approver))
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Matriz RACI') && str_contains($message, 'Registro de riesgos'));

    expect(planOf($project)->status->value)->toBe('open')
        ->and(planOf($project)->freezing_at)->toBeNull()
        ->and(PlanBaseline::query()->count())->toBe(0)
        ->and($project->fresh()->current_phase)->toBe(Phase::Planning);
});

it('la aprobación favorable avanza a Ejecución y congela las tres líneas base como versión 1 (FR-014)', function (): void {
    $project = planningProject($this->manager, $this->ready);
    completePlanFor($project, $this->manager);
    $approver = createStakeholderFor($project, ['name' => 'María Torres', 'role' => 'Sponsor']);

    $this->actingAs($this->manager)
        ->post(route('phases.approve', $project), planningApproval($project, $approver))
        ->assertRedirect(route('projects.phase', [$project, 'execution']))
        ->assertSessionHas('status', fn (string $message): bool => str_contains($message, 'congeladas'));

    $plan = planOf($project);
    $transition = $project->fresh()->phase_transitions[0];

    expect($project->fresh()->current_phase)->toBe(Phase::Execution)
        ->and($plan->status->value)->toBe('frozen')
        ->and($plan->baseline_version)->toBe(1)
        ->and($plan->frozen_by_transition_id)->toBe($transition['id'])
        ->and(PlanBaseline::query()->where('project_id', (string) $project->getKey())->count())->toBe(3);

    foreach (BaselineKind::cases() as $kind) {
        $baseline = PlanBaseline::query()->where('project_id', (string) $project->getKey())->where('kind', $kind->value)->firstOrFail();
        expect($baseline->version)->toBe(1)
            ->and($baseline->source['approver']['name'])->toBe('María Torres')
            ->and($baseline->source['approver']['stakeholder_id'])->toBe((string) $approver->getKey())
            ->and($baseline->source['transition_id'])->toBe($transition['id']);
    }
});

it('la aprobación rechazada no congela nada y el proyecto sigue en Planificación (esc. 4)', function (): void {
    $project = planningProject($this->manager, $this->ready);
    completePlanFor($project, $this->manager);
    $approver = createStakeholderFor($project);

    $this->actingAs($this->manager)
        ->post(route('phases.approve', $project), planningApproval($project, $approver, ['decision' => 'rejected', 'comment' => 'Falta detallar el riesgo.']))
        ->assertRedirect(route('projects.phase', [$project, 'planning']));

    expect($project->fresh()->current_phase)->toBe(Phase::Planning)
        ->and(planOf($project)->status->value)->toBe('open')
        ->and(PlanBaseline::query()->count())->toBe(0);
});

it('una versión del proyecto desactualizada libera el plan y no congela nada', function (): void {
    $project = planningProject($this->manager, $this->ready);
    completePlanFor($project, $this->manager);
    $approver = createStakeholderFor($project);

    $this->actingAs($this->manager)
        ->post(route('phases.approve', $project), planningApproval($project, $approver, ['version' => 99]))
        ->assertSessionHas('error');

    expect(planOf($project)->status->value)->toBe('open')
        ->and($project->fresh()->current_phase)->toBe(Phase::Planning)
        ->and(PlanBaseline::query()->count())->toBe(0);
});

it('responde con el mensaje de congelación si otra petición está congelando el plan', function (): void {
    $project = planningProject($this->manager, $this->ready);
    $plan = completePlanFor($project, $this->manager);
    $plan->update(['status' => 'freezing', 'freezing_at' => now()]);
    $approver = createStakeholderFor($project);

    $this->actingAs($this->manager)
        ->post(route('phases.approve', $project), planningApproval($project, $approver))
        ->assertSessionHas('error', 'La planificación se está congelando; vuelve a intentarlo en unos segundos.');

    expect($project->fresh()->current_phase)->toBe(Phase::Planning);
});

it('un proyecto sin plan en Planificación sigue el flujo de la spec 004 sin congelar nada', function (): void {
    $project = planningProject($this->manager, $this->ready);
    $approver = createStakeholderFor($project);

    $this->actingAs($this->manager)
        ->post(route('phases.approve', $project), planningApproval($project, $approver))
        ->assertRedirect(route('projects.phase', [$project, 'execution']));

    expect($project->fresh()->current_phase)->toBe(Phase::Execution)
        ->and(ProjectPlan::query()->count())->toBe(0)
        ->and(PlanBaseline::query()->count())->toBe(0);
});

it('otras fases no se ven afectadas: aprobar Inicio no toca el plan', function (): void {
    $project = initiationProject($this->manager, 'completed');
    $plan = createPlanFor($project, ['approach' => 'agile', 'approach_rationale' => 'x']);
    $approver = createStakeholderFor($project);

    $this->actingAs($this->manager)
        ->post(route('phases.approve', $project), planningApproval($project, $approver))
        ->assertRedirect();

    expect($plan->fresh()->status->value)->toBe('open')
        ->and(PlanBaseline::query()->count())->toBe(0);
});
