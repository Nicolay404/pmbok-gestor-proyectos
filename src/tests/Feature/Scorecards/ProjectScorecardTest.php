<?php

use App\Data\Evidence;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\DeliverableService;
use Database\Factories\ProjectFactory;
use Database\Seeders\ProjectStatusSeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    $this->seed(ProjectStatusSeeder::class);
});

it('muestra fase actual, días en fase, entregables, semáforo y bloques independientes en el CMI del proyecto', function (): void {
    $manager = User::factory()->manager()->create(['name' => 'Carlos Mendoza']);
    $project = Project::factory()
        ->managedBy($manager)
        ->inPhase(Phase::Planning)
        ->withDeliverables([
            ProjectFactory::deliverable(Phase::Planning, true, 'completed', ['name' => 'Plan de gestión', 'order' => 1]),
            ProjectFactory::deliverable(Phase::Planning, true, 'pending', ['name' => 'Línea base de costos', 'order' => 2]),
        ])
        ->create([
            'name' => 'Sistema de pagos',
            'created_at' => now()->subDays(18),
            'planned_end' => now()->addMonths(4),
        ]);

    $this->actingAs($manager)
        ->get(route('projects.scorecard', $project))
        ->assertOk()
        ->assertSee('Sistema de pagos')
        ->assertSee('Planificación')
        ->assertSee('18')
        ->assertSee('Línea base de costos')
        ->assertSee('En riesgo')
        ->assertSee('data-cmi-widget="project_health"', false)
        ->assertSee('data-cmi-widget="project_phase"', false)
        ->assertSee('data-cmi-widget="project_phase_days"', false)
        ->assertSee('data-cmi-widget="project_deliverables_summary"', false)
        ->assertSee('data-cmi-widget="project_deliverables_chart"', false)
        ->assertSee('data-cmi-widget="project_pending_deliverables"', false);
});

it('refleja de inmediato en el CMI del proyecto cuando se completa un entregable obligatorio', function (): void {
    $manager = User::factory()->manager()->create();
    $pending = ProjectFactory::deliverable(Phase::Planning, true, 'pending', ['name' => 'Cronograma maestro', 'order' => 1]);

    $project = Project::factory()
        ->managedBy($manager)
        ->inPhase(Phase::Planning)
        ->withDeliverables([$pending])
        ->create([
            'created_at' => now()->subDays(2),
            'planned_end' => now()->addMonths(4),
        ]);

    $this->actingAs($manager)
        ->get(route('projects.scorecard', $project))
        ->assertOk()
        ->assertSee('Cronograma maestro')
        ->assertSee('0/1');

    app(DeliverableService::class)->complete(
        $project,
        (string) $pending['id'],
        Evidence::link('https://docs.ejemplo.test/cronograma'),
        'Completado',
        $manager,
    );

    $this->actingAs($manager)
        ->get(route('projects.scorecard', $project->fresh()))
        ->assertOk()
        ->assertSee('1/1')
        ->assertSee('Listo para solicitar paso de fase');
});

it('muestra correctamente un proyecto cerrado sin alertas falsas', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create();
    $closed = Project::factory()
        ->managedBy($manager)
        ->inPhase(Phase::Closing)
        ->withStatus(ProjectStatus::Closed)
        ->create(['name' => 'Repositorio cerrado']);

    $this->actingAs($superadmin)
        ->get(route('projects.scorecard', $closed))
        ->assertOk()
        ->assertSee('Repositorio cerrado')
        ->assertSee('En curso')
        ->assertSee('Sin alertas activas');
});
