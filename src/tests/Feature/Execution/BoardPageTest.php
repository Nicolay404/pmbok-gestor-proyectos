<?php

use App\Enums\Phase;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec007Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = executionProject($this->manager);
    $this->plan = executionPlanFor($this->project);
    $this->member = createMemberFor($this->project, ['name' => 'Ana Paredes']);
});

it('muestra el resumen de Ejecución con los entregables y su enlace (FR-017, FR-019)', function (): void {
    $this->actingAs($this->manager)->get(route('execution.show', $this->project))
        ->assertOk()
        ->assertSee('Tareas con responsable y avance')
        ->assertSee('Registro de horas y costos reales')
        ->assertSee('Registro de incidentes')
        ->assertSee('Entregables con aceptación del cliente');
});

it('muestra el tablero editable en Ejecución y en Seguimiento y control (FR-019)', function (Phase $phase): void {
    $project = executionProject($this->manager, [], phase: $phase);
    executionPlanFor($project);
    createMemberFor($project);
    createTaskFor($project, ['name' => 'Diseñar pantallas']);

    $this->actingAs($this->manager)->get(route('tasks.index', $project))
        ->assertOk()
        ->assertSee('Diseñar pantallas')
        ->assertSee('Nueva tarea')
        ->assertSee('Mover a')
        ->assertSee('Por hacer')->assertSee('En curso')->assertSee('En revisión')->assertSee('Hecha');
})->with([
    'ejecución' => Phase::Execution,
    'seguimiento y control' => Phase::MonitoringControl,
]);

it('explica que la sección se habilita al llegar a Ejecución antes de esa fase', function (Phase $phase): void {
    $project = executionProject($this->manager, [], phase: $phase);

    $this->actingAs($this->manager)->get(route('tasks.index', $project))
        ->assertOk()
        ->assertSee('se habilita al llegar a Ejecución')
        ->assertDontSee('Nueva tarea');
})->with([
    'inicio' => Phase::Initiation,
    'planificación' => Phase::Planning,
]);

it('deja el tablero de solo lectura en Cierre y para el Superadmin', function (): void {
    $closing = executionProject($this->manager, [], phase: Phase::Closing);
    createTaskFor($closing, ['name' => 'Tarea cerrada']);
    $superadmin = User::factory()->superadmin()->create();
    createTaskFor($this->project, ['name' => 'Tarea visible']);

    $this->actingAs($this->manager)->get(route('tasks.index', $closing))
        ->assertOk()->assertSee('Tarea cerrada')->assertSee('solo lectura')->assertDontSee('Nueva tarea')->assertDontSee('Mover a');

    $this->actingAs($superadmin)->get(route('tasks.index', $this->project))
        ->assertOk()->assertSee('Tarea visible')->assertDontSee('Nueva tarea')->assertDontSee('Mover a');
});

it('avisa de las actividades y los elementos sin tarea y ofrece crearla (FR-006)', function (): void {
    $build = $this->plan->activities[0];
    $loose = $this->plan->activities[1];
    $story = $this->plan->scope_items[1];

    $response = $this->actingAs($this->manager)->get(route('tasks.index', $this->project))->assertOk();

    $response->assertSee('Actividades sin tarea')
        ->assertSee('Capacitación')
        ->assertDontSee('Entrega del MVP')
        ->assertSee('Consultar horarios')
        ->assertSee('crear=actividad%3A'.$loose['id'], false)
        ->assertSee('crear=backlog%3A'.$story['id'], false);

    createTaskFor($this->project, ['activity_id' => $build['id']]);
    createTaskFor($this->project, ['activity_id' => $loose['id']]);
    createTaskFor($this->project, ['backlog_item_id' => $story['id']]);

    $this->actingAs($this->manager)->get(route('tasks.index', $this->project))
        ->assertOk()->assertDontSee('Actividades sin tarea')->assertDontSee('Elementos del backlog sin tarea');
});

it('marca la tarea sin vínculo y la de un responsable dado de baja', function (): void {
    $left = createMemberFor($this->project, ['name' => 'Eva Ruiz', 'left_on' => now()->subDay()->startOfDay()]);
    createTaskFor($this->project, ['name' => 'Sin vínculo']);
    createTaskFor($this->project, ['name' => 'Huérfana', 'activity_id' => $this->plan->activities[0]['id'], 'assignee' => ['type' => 'team_member', 'id' => (string) $left->getKey(), 'name' => 'Eva Ruiz']]);

    $this->actingAs($this->manager)->get(route('tasks.index', $this->project))
        ->assertOk()
        ->assertSee('Sin vínculo con el plan')
        ->assertSee('sin responsable activo');
});

it('abre un único diálogo de edición con la consulta ?tarea= (research R6)', function (): void {
    $task = createTaskFor($this->project, ['name' => 'Editable', 'assignee' => ['type' => 'team_member', 'id' => (string) $this->member->getKey(), 'name' => 'Ana Paredes']]);
    createTaskFor($this->project, ['name' => 'Otra']);

    $html = $this->actingAs($this->manager)->get(route('tasks.index', [$this->project, 'tarea' => (string) $task->getKey()]))->assertOk()->getContent();

    expect(substr_count($html, 'id="dlg-task-edit"'))->toBe(1)
        ->and(substr_count($html, 'id="dlg-task-new"'))->toBe(1);

    $this->actingAs($this->manager)->get(route('tasks.index', $this->project))->assertDontSee('dlg-task-edit');
});
