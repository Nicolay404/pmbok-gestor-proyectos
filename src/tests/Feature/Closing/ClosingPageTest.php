<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\ChangeRequest;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = closingProject($this->manager);
    $this->plan = executionPlanFor($this->project);
    createTaskFor($this->project, ['name' => 'Construir', 'activity_id' => $this->plan->activities[0]['id'], 'status' => 'done', 'progress' => 100]);
});

it('muestra al gerente las condiciones de cierre con lo pendiente y su enlace', function (): void {
    ChangeRequest::factory()->forProject($this->project)->create(['title' => 'Ampliar licencias']);

    $this->actingAs($this->manager)->get(route('closing.index', $this->project))
        ->assertOk()
        ->assertSee('Verificación de cierre')
        ->assertSee('Entregables aceptados')
        ->assertSee('Plataforma web')
        ->assertSee('Ampliar licencias')
        ->assertSee(route('deliveries.index', $this->project), false)
        ->assertSee(route('changes.index', $this->project), false)
        ->assertSee('No se puede aprobar el cierre');
});

it('permite al Superadmin consultar la verificación', function (): void {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)->get(route('closing.index', $this->project))->assertOk()->assertSee('Verificación de cierre');
});

it('sigue disponible para consulta con el proyecto Cerrado', function (): void {
    $closed = closingProject($this->manager, status: ProjectStatus::Closed);

    $this->actingAs($this->manager)->get(route('closing.index', $closed))->assertOk()->assertSee('Verificación de cierre');
});

it('niega la verificación a un gerente ajeno', function (): void {
    $other = User::factory()->manager()->create();

    $this->actingAs($other)->get(route('closing.index', $this->project))->assertForbidden();
});

it('responde 404 mientras el proyecto no llegó a Cierre', function (): void {
    $early = closingProject($this->manager, phase: Phase::Execution);

    $this->actingAs($this->manager)->get(route('closing.index', $early))->assertNotFound();
});

it('exige iniciar sesión', function (): void {
    $this->get(route('closing.index', $this->project))->assertRedirect(route('login'));
});
