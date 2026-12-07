<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DemoProjectSeeder;
use Database\Seeders\UserSeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();
    seedProjectCatalogs();

    $this->superadmin = User::factory()->superadmin()->create();
    $this->manager = User::factory()->manager()->create(['name' => 'Rosa Gerente']);
});

it('lista los proyectos con las columnas de FR-018', function (): void {
    Project::factory()->managedBy($this->manager)->inPhase(Phase::Execution)->create(['name' => 'Portal de clientes']);

    $this->actingAs($this->superadmin)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertSeeInOrder(['Proyecto', 'Gerente', 'Fase actual', 'Estado', 'Última modificación'])
        ->assertSee('Portal de clientes')
        ->assertSee('Rosa Gerente')
        ->assertSee('Ejecución')
        ->assertSee('Activo')
        ->assertSee('Nuevo proyecto');
});

it('muestra los filtros con contadores y aplica la selección', function (): void {
    Project::factory()->managedBy($this->manager)->inPhase(Phase::Execution)->create(['name' => 'Proyecto en ejecución']);
    Project::factory()->managedBy($this->manager)->inPhase(Phase::Initiation)->create(['name' => 'Proyecto en inicio']);

    $this->actingAs($this->superadmin)
        ->get(route('projects.index', ['fase' => 'execution']))
        ->assertOk()
        ->assertSee('Proyecto en ejecución')
        ->assertDontSee('Proyecto en inicio')
        ->assertSee('Ejecución (1)')
        ->assertSee('Inicio (1)')
        ->assertSee('Rosa Gerente (1)');
});

it('muestra un estado vacío con "Quitar filtros"', function (): void {
    Project::factory()->managedBy($this->manager)->inPhase(Phase::Execution)->create();

    $this->actingAs($this->superadmin)
        ->get(route('projects.index', ['fase' => 'closing']))
        ->assertOk()
        ->assertSee('Ningún proyecto cumple los filtros')
        ->assertSee('Quitar filtros');
});

it('no ofrece el filtro de gerente ni el alta a un gerente', function (): void {
    Project::factory()->managedBy($this->manager)->create(['name' => 'Mi proyecto']);

    $this->actingAs($this->manager)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertSee('Mi proyecto')
        ->assertDontSee('Filtrar por gerente')
        ->assertDontSee('Nuevo proyecto');
});

it('avisa al Superadmin de los proyectos con gerente desactivado', function (): void {
    $inactive = User::factory()->manager()->inactive()->create();
    Project::factory()->managedBy($inactive)->create();

    $this->actingAs($this->superadmin)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertSee('1 proyecto tiene un gerente desactivado');
});

it('responde en menos de 2 segundos con los datos de demostración (SC-005)', function (): void {
    (new UserSeeder)->run();
    (new DemoProjectSeeder)->run();
    $pmo = User::query()->where('email', 'pmo@pmbok.local')->firstOrFail();

    $this->actingAs($pmo)->get(route('projects.index'))->assertOk();

    $start = microtime(true);
    $this->actingAs($pmo)
        ->get(route('projects.index', ['fase' => 'execution', 'estado' => ProjectStatus::Active->value]))
        ->assertOk();

    expect(microtime(true) - $start)->toBeLessThan(2.0);
});
