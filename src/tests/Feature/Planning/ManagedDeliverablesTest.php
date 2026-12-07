<?php

use App\Data\Evidence;
use App\Exceptions\Phases\DeliverableManagedByArtifact;
use App\Models\Project;
use App\Models\User;
use App\Services\DeliverableService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->service = app(DeliverableService::class);
    $this->project = planningProject($this->manager);
});

function planningDeliverableId(Project $project, string $key): string
{
    return (string) collect($project->fresh()->deliverables)->firstWhere('key', $key)['id'];
}

it('no deja completar a mano ninguno de los 8 entregables de Planificación (FR-024)', function (string $key, string $artifact): void {
    expect(fn () => $this->service->complete($this->project, planningDeliverableId($this->project, $key), Evidence::link('https://ejemplo.test'), null, $this->manager))
        ->toThrow(DeliverableManagedByArtifact::class, "Este entregable se completa desde {$artifact}.");

    expect(planningStatuses($this->project)[$key])->toBe('pending');
})->with([
    ['development_approach', 'el enfoque de la planificación'],
    ['scope_wbs', 'el alcance de la planificación'],
    ['schedule', 'el cronograma de la planificación'],
    ['cost_baseline', 'el presupuesto de la planificación'],
    ['raci_matrix', 'la matriz RACI de la planificación'],
    ['risk_register', 'el registro de riesgos de la planificación'],
    ['communications_plan', 'el plan de comunicaciones de la planificación'],
    ['quality_criteria', 'los criterios de calidad de la planificación'],
]);

it('no deja reabrirlos a mano', function (string $key): void {
    $project = planningProject($this->manager, [$key => 'completed']);

    expect(fn () => $this->service->reopen($project, planningDeliverableId($project, $key), $this->manager))
        ->toThrow(DeliverableManagedByArtifact::class);

    expect(planningStatuses($project)[$key])->toBe('completed');
})->with(['development_approach', 'scope_wbs', 'schedule', 'cost_baseline', 'raci_matrix', 'risk_register', 'communications_plan', 'quality_criteria']);

it('completeByKey y reopenByKey siguen siendo la vía de los artefactos (contrato del motor)', function (string $key): void {
    expect($this->service->completeByKey($this->project, $key, Evidence::link('https://ejemplo.test/doc'), $this->manager))->toBeTrue()
        ->and(planningStatuses($this->project)[$key])->toBe('completed')
        ->and($this->service->reopenByKey($this->project->fresh(), $key, $this->manager))->toBeTrue();
})->with(['raci_matrix', 'risk_register', 'communications_plan', 'quality_criteria']);

it('las rutas manuales vuelven con el mensaje del artefacto', function (): void {
    $this->actingAs($this->manager)
        ->from(route('projects.phase', [$this->project, 'planning']))
        ->post(route('deliverables.complete', [$this->project, planningDeliverableId($this->project, 'schedule')]), [
            'evidence_type' => 'link', 'evidence_url' => 'https://ejemplo.test/cronograma',
        ])
        ->assertSessionHas('error', 'Este entregable se completa desde el cronograma de la planificación.');

    $done = planningProject($this->manager, ['cost_baseline' => 'completed']);
    $this->actingAs($this->manager)
        ->from(route('projects.phase', [$done, 'planning']))
        ->post(route('deliverables.reopen', [$done, planningDeliverableId($done, 'cost_baseline')]))
        ->assertSessionHas('error', 'Este entregable se completa desde el presupuesto de la planificación.');
});

it('la pestaña de Planificación muestra el enlace al artefacto en las 8 claves y ningún botón manual', function (): void {
    $this->actingAs($this->manager)
        ->get(route('projects.phase', [$this->project, 'planning']))
        ->assertOk()
        ->assertSee('Elegir el enfoque')
        ->assertSee('Ir al alcance')
        ->assertSee('Ir al cronograma')
        ->assertSee('Ir al presupuesto')
        ->assertSee('Ir a la matriz')
        ->assertSee('Ir a los riesgos')
        ->assertSee('Ir al plan')
        ->assertSee('Ir a los criterios')
        ->assertSee(route('schedule.index', $this->project), false)
        ->assertDontSee('Marcar como completo');
});
