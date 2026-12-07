<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\PlanningDeliverableSync;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();

    $this->sync = app(PlanningDeliverableSync::class);
    $this->manager = User::factory()->manager()->create();
});

/**
 * @param  array<string, mixed>  $values
 */
function patchPlan(Project $project, array $values): void
{
    ProjectPlan::query()->where('project_id', (string) $project->getKey())->firstOrFail()->update($values);
}

/**
 * @return array<string, mixed>
 */
function evidenceOf(Project $project, string $key): array
{
    return collect($project->fresh()->deliverables)->firstWhere('key', $key)['evidence'];
}

it('completa las 4 claves de la parte P1 con un plan completo y deja las demás intactas (research R5)', function (): void {
    $project = planningProject($this->manager);
    completePlanFor($project, $this->manager);

    $this->sync->sync($project, $this->manager);

    expect(planningStatuses($project))->toBe([
        'development_approach' => 'completed',
        'scope_wbs' => 'completed',
        'schedule' => 'completed',
        'cost_baseline' => 'completed',
        'raci_matrix' => 'pending',
        'risk_register' => 'pending',
        'communications_plan' => 'pending',
        'quality_criteria' => 'pending',
    ]);

    $id = $project->getKey();
    expect(evidenceOf($project, 'development_approach')['url'])->toEndWith("/proyectos/{$id}/planificacion")
        ->and(evidenceOf($project, 'scope_wbs')['url'])->toEndWith("/proyectos/{$id}/planificacion/alcance")
        ->and(evidenceOf($project, 'schedule')['url'])->toEndWith("/proyectos/{$id}/planificacion/cronograma")
        ->and(evidenceOf($project, 'cost_baseline')['url'])->toEndWith("/proyectos/{$id}/planificacion/presupuesto")
        ->and(evidenceOf($project, 'schedule')['type'])->toBe('link');
});

it('exige la declaración de alcance y al menos un paquete de trabajo o elemento de backlog para scope_wbs', function (): void {
    $project = planningProject($this->manager);

    createPlanFor($project, ['scope_statement' => ['included' => null, 'excluded' => null], 'scope_items' => [planScopeItem()]]);
    $this->sync->sync($project, $this->manager);
    expect(planningStatuses($project)['scope_wbs'])->toBe('pending');

    patchPlan($project, ['scope_statement' => ['included' => 'Portal', 'excluded' => null], 'scope_items' => []]);
    $this->sync->sync($project->fresh(), $this->manager);
    expect(planningStatuses($project)['scope_wbs'])->toBe('pending');

    patchPlan($project, ['scope_items' => [planScopeItem(['kind' => 'backlog'])]]);
    $this->sync->sync($project->fresh(), $this->manager);
    expect(planningStatuses($project)['scope_wbs'])->toBe('completed');
});

it('exige al menos una actividad y un hito para schedule', function (): void {
    $project = planningProject($this->manager);
    $actividad = planActivity();

    createPlanFor($project, ['activities' => [$actividad]]);
    $this->sync->sync($project, $this->manager);
    expect(planningStatuses($project)['schedule'])->toBe('pending');

    $hito = planActivity(['is_milestone' => true, 'start' => $actividad['end']->copy(), 'end' => $actividad['end']->copy()]);
    patchPlan($project, ['activities' => [$actividad, $hito]]);
    $this->sync->sync($project->fresh(), $this->manager);
    expect(planningStatuses($project)['schedule'])->toBe('completed');
});

it('reabre los entregables cuando el plan deja de cumplir su condición (FR-024)', function (): void {
    $project = planningProject($this->manager, ['development_approach' => 'completed', 'schedule' => 'completed', 'cost_baseline' => 'completed']);
    createPlanFor($project, ['approach' => null]);

    $this->sync->sync($project, $this->manager);

    expect(planningStatuses($project)['development_approach'])->toBe('pending')
        ->and(planningStatuses($project)['schedule'])->toBe('pending')
        ->and(planningStatuses($project)['cost_baseline'])->toBe('pending');
});

it('sin plan deja todo pendiente', function (): void {
    $project = planningProject($this->manager, ['scope_wbs' => 'completed']);

    $this->sync->sync($project, $this->manager);

    expect(planningStatuses($project)['scope_wbs'])->toBe('pending');
});

it('es idempotente: si nada cambia no escribe ni audita otra vez (research R3 de la 004)', function (): void {
    $project = planningProject($this->manager);
    completePlanFor($project, $this->manager);

    $this->sync->sync($project, $this->manager);
    $version = $project->fresh()->updated_at;
    $entries = AuditLog::query()->count();

    $this->sync->sync($project->fresh(), $this->manager);

    expect(AuditLog::query()->count())->toBe($entries)
        ->and($project->fresh()->updated_at)->toEqual($version);
});

it('no toca los entregables si el proyecto no está en Planificación o no está Activo', function (Phase $phase, ProjectStatus $status): void {
    $project = planningProject($this->manager, [], $status);
    $project->update(['current_phase' => $phase->value]);
    completePlanFor($project, $this->manager);

    $this->sync->sync($project->fresh(), $this->manager);

    expect(planningStatuses($project))->each->toBe('pending')
        ->and(AuditLog::query()->count())->toBe(0);
})->with([
    'en Ejecución' => [Phase::Execution, ProjectStatus::Active],
    'en pausa' => [Phase::Planning, ProjectStatus::Paused],
]);
