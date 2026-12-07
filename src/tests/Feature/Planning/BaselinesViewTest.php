<?php

use App\Enums\Phase;
use App\Models\Project;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = planningProject($this->manager, array_fill_keys(
        ['development_approach', 'scope_wbs', 'schedule', 'cost_baseline', 'raci_matrix', 'risk_register', 'communications_plan', 'quality_criteria'],
        'completed',
    ));
    completePlanFor($this->project, $this->manager);
    $this->approver = createStakeholderFor($this->project, ['name' => 'María Torres', 'role' => 'Sponsor']);
});

it('antes de congelar explica que las líneas base siguen abiertas', function (): void {
    $this->actingAs($this->manager)
        ->get(route('baselines.index', $this->project))
        ->assertOk()
        ->assertSee('Las líneas base todavía no están congeladas')
        ->assertSee('Abiertas');
});

it('muestra la versión vigente de las tres líneas base con su fecha, la aprobación y el detalle congelado (FR-016)', function (): void {
    $this->actingAs($this->manager)->post(route('phases.approve', $this->project), [
        'version' => $this->project->fresh()->version,
        'decision' => 'approved',
        'stakeholder_id' => (string) $this->approver->getKey(),
        'approved_on' => now()->toDateString(),
        'comment' => 'Planificación aprobada.',
    ]);

    $this->actingAs($this->manager)
        ->get(route('baselines.index', $this->project))
        ->assertOk()
        ->assertSee('Línea base de alcance')
        ->assertSee('Línea base de cronograma')
        ->assertSee('Línea base de costo')
        ->assertSee('Versión 1')
        ->assertSee('Aprobada por María Torres')
        ->assertSee('Sponsor')
        ->assertSee(now()->format('d/m/Y'))
        ->assertSee('Predictivo')
        ->assertSee('Portal web de matrículas.')
        ->assertSee('Plataforma web')
        ->assertSee('Construcción')
        ->assertSee('Entrega del MVP')
        ->assertSee('US$ 5.000,00')
        ->assertSee('Equipo de desarrollo');
});

it('un proyecto sin líneas base muestra "Sin línea base registrada"', function (): void {
    $project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Closing)->create();

    $this->actingAs($this->manager)
        ->get(route('baselines.index', $project))
        ->assertOk()
        ->assertSee('Sin línea base registrada');
});
