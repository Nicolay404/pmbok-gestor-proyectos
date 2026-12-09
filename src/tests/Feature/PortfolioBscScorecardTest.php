<?php

use App\Data\CharterData;
use App\Enums\Phase;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec010Collections();
});

it('muestra en el CMI del portafolio el ranking de salud, presupuesto planificado vs ejecutado e indicadores generales', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create(['name' => 'Laura PMO']);

    $project = Project::factory()->managedBy($manager)->create([
        'name' => 'Plataforma Finanzas',
        'current_phase' => Phase::Execution->value,
        'planned_start' => Carbon::today()->subDays(10),
        'planned_end' => Carbon::today()->addDays(40),
    ]);
    ProjectCharter::query()->create([
        'project_id' => $project->getProjectId(),
        'status' => 'approved',
        'preliminary_budget_cents' => 250_000,
    ]);

    $this->actingAs($superadmin)
        ->get(route('scorecards.portfolio'))
        ->assertOk()
        ->assertSee('Ranking de salud de los proyectos')
        ->assertSee('Presupuesto planificado frente a ejecutado')
        ->assertSee('Indicadores generales del portafolio (4 perspectivas)')
        ->assertSee('Plataforma Finanzas')
        ->assertSee(CharterData::formatBudget(250_000));
});

it('aplica filtros por gerente, fase y orden del ranking en el CMI del portafolio', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $managerA = User::factory()->manager()->create(['name' => 'Gerente Uno']);
    $managerB = User::factory()->manager()->create(['name' => 'Gerente Dos']);

    Project::factory()->managedBy($managerA)->create([
        'name' => 'Proyecto Exclusivo A',
        'current_phase' => Phase::Execution->value,
    ]);
    Project::factory()->managedBy($managerB)->create([
        'name' => 'Proyecto Exclusivo B',
        'current_phase' => Phase::Initiation->value,
    ]);

    $this->actingAs($superadmin)
        ->get(route('scorecards.portfolio', [
            'gerente' => (string) $managerA->getKey(),
            'fase' => Phase::Execution->value,
            'orden' => 'critical_first',
        ]))
        ->assertOk()
        ->assertSee('Proyecto Exclusivo A')
        ->assertDontSee('Proyecto Exclusivo B');
});

it('rechaza con 403 al Administrador en el CMI completo del portafolio', function (): void {
    $manager = User::factory()->manager()->create();

    $this->actingAs($manager)
        ->get(route('scorecards.portfolio'))
        ->assertForbidden();
});
