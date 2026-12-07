<?php

use App\Models\Project;
use App\Models\User;
use Database\Seeders\ProjectStatusSeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    $this->seed(ProjectStatusSeeder::class);
});

it('bloquea con HTTP 403 en español cuando un Administrador intenta abrir el CMI del portafolio o un proyecto ajeno', function (): void {
    $managerA = User::factory()->manager()->create();
    $managerB = User::factory()->manager()->create();
    $projectA = Project::factory()->managedBy($managerA)->create(['name' => 'Proyecto Propio A']);
    $projectB = Project::factory()->managedBy($managerB)->create(['name' => 'Proyecto Ajeno B']);

    $this->actingAs($managerA)
        ->get(route('scorecards.portfolio'))
        ->assertForbidden()
        ->assertSee('Acceso denegado');

    $this->actingAs($managerA)
        ->get(route('projects.scorecard', $projectB))
        ->assertForbidden()
        ->assertSee('Acceso denegado');

    $this->actingAs($managerA)
        ->get(route('projects.scorecard', $projectA))
        ->assertOk()
        ->assertSee('Proyecto Propio A');
});

it('permite al Superadmin consultar el CMI del portafolio y el CMI de cualquier proyecto y redirige /cmi al portafolio', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $managerA = User::factory()->manager()->create();
    $managerB = User::factory()->manager()->create();
    $projectA = Project::factory()->managedBy($managerA)->create(['name' => 'Proyecto A']);
    $projectB = Project::factory()->managedBy($managerB)->create(['name' => 'Proyecto B']);

    $this->actingAs($superadmin)
        ->get(route('scorecards.index'))
        ->assertRedirect(route('scorecards.portfolio'));

    $this->actingAs($superadmin)
        ->get(route('scorecards.portfolio'))
        ->assertOk()
        ->assertSee('Proyecto A')
        ->assertSee('Proyecto B');

    $this->actingAs($superadmin)
        ->get(route('projects.scorecard', $projectA))
        ->assertOk();

    $this->actingAs($superadmin)
        ->get(route('projects.scorecard', $projectB))
        ->assertOk();
});

it('redirige al inicio de sesión a visitantes no autenticados y a usuarios desactivados', function (): void {
    $inactiveManager = User::factory()->manager()->inactive()->create();
    $project = Project::factory()->managedBy($inactiveManager)->create();

    $this->get(route('scorecards.index'))->assertRedirect(route('login'));
    $this->get(route('scorecards.portfolio'))->assertRedirect(route('login'));
    $this->get(route('projects.scorecard', $project))->assertRedirect(route('login'));

    $this->actingAs($inactiveManager)
        ->get(route('scorecards.index'))
        ->assertRedirect(route('login'));
});
