<?php

use App\Data\ApprovalData;
use App\Enums\Phase;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngine;
use Database\Factories\ProjectFactory;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->superadmin = User::factory()->superadmin()->create();

    // Proyecto en Planificación con 2 de 4 obligatorios completos (prueba independiente de la historia 3).
    $this->project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Initiation)->withDeliverables([
        ProjectFactory::deliverable(Phase::Initiation, true, 'completed', ['name' => 'Acta de constitución']),
        ProjectFactory::deliverable(Phase::Planning, true, 'completed', ['name' => 'Cronograma con hitos']),
        ProjectFactory::deliverable(Phase::Planning, true, 'completed', ['name' => 'Matriz RACI']),
        ProjectFactory::deliverable(Phase::Planning, true, 'pending', ['name' => 'Registro de riesgos']),
        ProjectFactory::deliverable(Phase::Planning, true, 'pending', ['name' => 'Plan de comunicaciones']),
        ProjectFactory::deliverable(Phase::Execution, true, 'pending', ['name' => 'Tablero de tareas']),
    ])->create();

    $this->project = app(PhaseEngine::class)->recordApproval(
        $this->project,
        1,
        new ApprovalData(true, 'María Torres', 'Sponsor', now()->startOfDay(), 'Acta aprobada por el sponsor'),
        $this->manager,
    );
});

it('muestra el indicador de las 5 fases con su estado en texto (FR-016)', function (): void {
    $response = $this->actingAs($this->manager)->get(route('projects.phase', [$this->project, 'planning']));

    $response->assertOk()
        ->assertSeeInOrder(['Inicio', 'Completada', 'Planificación', 'Actual', 'Ejecución', 'Bloqueada', 'Seguimiento y control', 'Bloqueada', 'Cierre', 'Bloqueada'])
        ->assertSee('aria-current="step"', false);
});

it('dice cuántos obligatorios faltan y cuáles son (FR-017)', function (): void {
    $this->actingAs($this->manager)
        ->get(route('projects.phase', [$this->project, 'planning']))
        ->assertOk()
        ->assertSee('Te faltan 2 de 4 entregables obligatorios para avanzar')
        ->assertSee('Registro de riesgos')
        ->assertSee('Plan de comunicaciones');
});

it('indica que ya se puede registrar la aprobación cuando no falta nada', function (): void {
    $project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Execution)->withDeliverables([
        ProjectFactory::deliverable(Phase::Execution, true, 'completed'),
    ])->create();

    $this->actingAs($this->manager)
        ->get(route('projects.phase', [$project, 'execution']))
        ->assertOk()
        ->assertSee('Ya puedes registrar la aprobación para avanzar')
        ->assertSee('Registrar aprobación');
});

it('muestra una fase anterior en solo lectura con su registro de aprobación (historia 3, escenario 4)', function (): void {
    $this->actingAs($this->manager)
        ->get(route('projects.phase', [$this->project, 'initiation']))
        ->assertOk()
        ->assertSee('Fase completada: solo lectura')
        ->assertSee('Acta aprobada por el sponsor')
        ->assertSee('María Torres')
        ->assertDontSee('Marcar como completo');
});

it('muestra una fase futura como bloqueada', function (): void {
    $this->actingAs($this->manager)
        ->get(route('projects.phase', [$this->project, 'execution']))
        ->assertOk()
        ->assertSee('Bloqueada hasta aprobar Planificación')
        ->assertDontSee('Marcar como completo');
});

it('muestra al Superadmin el proyecto sin acciones de gerente (FR-005)', function (): void {
    $this->actingAs($this->superadmin)
        ->get(route('projects.phase', [$this->project, 'planning']))
        ->assertOk()
        ->assertSee('Registro de riesgos')
        ->assertDontSee('Marcar como completo')
        ->assertDontSee('Registrar aprobación')
        ->assertSee('Retroceder de fase');
});

it('ofrece al gerente las acciones de su fase actual', function (): void {
    $this->actingAs($this->manager)
        ->get(route('projects.phase', [$this->project, 'planning']))
        ->assertOk()
        ->assertSee('Marcar como completo')
        ->assertSee('Añadir entregable opcional')
        ->assertDontSee('Retroceder de fase');
});

it('redirige la ficha del proyecto a la fase actual y responde 404 a una fase inexistente', function (): void {
    $this->actingAs($this->manager)
        ->get(route('projects.show', $this->project))
        ->assertRedirect(route('projects.phase', [$this->project, 'planning']));

    $this->actingAs($this->manager)
        ->get('/proyectos/'.$this->project->getKey().'/fases/no-existe')
        ->assertNotFound();
});
