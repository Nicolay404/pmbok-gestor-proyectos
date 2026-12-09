<?php

use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ProjectStatusSeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
});

it('muestra el CMI del portafolio sobre los 5 proyectos sembrados con distribución, alertas y enlaces a cada CMI', function (): void {
    $this->seed(DatabaseSeeder::class);
    $superadmin = User::query()->where('email', 'pmo@pmbok.local')->firstOrFail();
    $pausedProject = Project::query()->where('name', 'App móvil de biblioteca')->firstOrFail();

    $response = $this->actingAs($superadmin)
        ->get(route('scorecards.portfolio'))
        ->assertOk()
        ->assertSee('Cuadro de mando del portafolio')
        ->assertSee('data-cmi-widget="portfolio_summary_kpis"', false)
        ->assertSee('data-cmi-widget="portfolio_alerts"', false)
        ->assertSee('data-cmi-widget="portfolio_by_phase"', false)
        ->assertSee('data-cmi-widget="portfolio_by_manager"', false)
        ->assertSee('data-cmi-widget="portfolio_projects_table"', false)
        ->assertSee('App móvil de biblioteca')
        ->assertSee('Proyecto en pausa administrativa')
        ->assertSee('Carlos Mendoza')
        ->assertSee('Lucía Herrera')
        ->assertSee('Diego Paredes')
        ->assertSee(route('projects.scorecard', $pausedProject));

    expect($response->viewData('portfolio')->totalProjects)->toBe(6);
});

it('filtra la tabla gerencial del portafolio por salud y fase y valida parámetros inválidos', function (): void {
    $this->seed(DatabaseSeeder::class);
    $superadmin = User::query()->where('email', 'pmo@pmbok.local')->firstOrFail();

    $filtered = $this->actingAs($superadmin)
        ->get(route('scorecards.portfolio', ['salud' => 'amber']))
        ->assertOk();

    expect($filtered->viewData('portfolio')->projects)->toHaveCount(1)
        ->and($filtered->viewData('portfolio')->projects[0]->project->name)->toBe('App móvil de biblioteca');

    $this->actingAs($superadmin)
        ->from(route('scorecards.portfolio'))
        ->get(route('scorecards.portfolio', ['salud' => 'invalido']))
        ->assertRedirect(route('scorecards.portfolio'))
        ->assertSessionHasErrors('salud');
});

it('muestra estados vacíos claros cuando el portafolio no tiene proyectos', function (): void {
    $this->seed(ProjectStatusSeeder::class);
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)
        ->get(route('scorecards.portfolio'))
        ->assertOk()
        ->assertSee('Sin alertas activas en el portafolio')
        ->assertSee('No hay proyectos registrados todavía');
});
