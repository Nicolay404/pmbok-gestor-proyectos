<?php

use App\Enums\Phase;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\ProjectStatusSeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    $this->seed(ProjectStatusSeeder::class);
});

it('muestra al Administrador únicamente los cuadros de mando de sus proyectos asignados', function (): void {
    $managerA = User::factory()->manager()->create(['name' => 'Carlos Mendoza']);
    $managerB = User::factory()->manager()->create(['name' => 'Lucía Herrera']);

    $ownProject = Project::factory()->managedBy($managerA)->inPhase(Phase::Execution)->create([
        'name' => 'Proyecto Propio Carlos',
        'planned_end' => now()->addMonths(4),
    ]);
    Project::factory()->managedBy($managerB)->inPhase(Phase::Planning)->create([
        'name' => 'Proyecto Secreto Lucía',
        'planned_end' => now()->addMonths(4),
    ]);

    $this->actingAs($managerA)
        ->get(route('scorecards.index'))
        ->assertOk()
        ->assertSee('Mis cuadros de mando')
        ->assertSee('Proyecto Propio Carlos')
        ->assertSee(route('projects.scorecard', $ownProject))
        ->assertDontSee('Proyecto Secreto Lucía');
});

it('muestra un estado vacío orientador cuando el gerente no tiene proyectos asignados', function (): void {
    $managerWithoutProjects = User::factory()->manager()->create();

    $this->actingAs($managerWithoutProjects)
        ->get(route('scorecards.index'))
        ->assertOk()
        ->assertSee('Aún no tienes proyectos asignados');
});
