<?php

use App\Enums\HealthStatus;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\PortfolioScorecardService;
use Database\Factories\ProjectFactory;
use Database\Seeders\ProjectStatusSeeder;
use Illuminate\Support\Carbon;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    $this->seed(ProjectStatusSeeder::class);
});

it('consolida totales de salud, distribución por las 5 fases, por gerente y alertas priorizadas', function (): void {
    $asOf = Carbon::parse('2026-12-30 12:00:00');
    $managerA = User::factory()->manager()->create(['name' => 'Carlos Mendoza']);
    $managerB = User::factory()->manager()->inactive()->create(['name' => 'Diego Inactivo']);

    // Verde (Inicio)
    Project::factory()->managedBy($managerA)->inPhase(Phase::Initiation)->create([
        'name' => 'Proyecto Verde',
        'created_at' => $asOf->copy()->subDays(3),
        'planned_end' => $asOf->copy()->addMonths(3),
    ]);

    // Ámbar (Planificación, en pausa)
    Project::factory()->managedBy($managerA)->inPhase(Phase::Planning)->withStatus(ProjectStatus::Paused)->create([
        'name' => 'Proyecto Ámbar',
        'created_at' => $asOf->copy()->subDays(20),
        'planned_end' => $asOf->copy()->addMonths(3),
    ]);

    // Rojo (Ejecución, gerente desactivado + >30 días con obligatorio pendiente)
    Project::factory()
        ->managedBy($managerB)
        ->inPhase(Phase::Execution)
        ->withDeliverables([ProjectFactory::deliverable(Phase::Execution, true, 'pending')])
        ->create([
            'name' => 'Proyecto Rojo',
            'created_at' => $asOf->copy()->subDays(35),
            'planned_end' => $asOf->copy()->addMonths(3),
        ]);

    $service = app(PortfolioScorecardService::class);
    $portfolio = $service->build([], $asOf);

    expect($portfolio->totalProjects)->toBe(3)
        ->and($portfolio->healthCounts)->toBe(['green' => 1, 'amber' => 1, 'red' => 1])
        ->and($portfolio->byPhase)->toHaveCount(5)
        ->and($portfolio->byPhase[0]['count'])->toBe(1) // Initiation
        ->and($portfolio->byPhase[1]['count'])->toBe(1) // Planning
        ->and($portfolio->byPhase[2]['count'])->toBe(1) // Execution
        ->and($portfolio->byPhase[3]['count'])->toBe(0) // MonitoringControl
        ->and($portfolio->byPhase[4]['count'])->toBe(0) // Closing
        ->and($portfolio->byManager)->toHaveCount(2)
        ->and($portfolio->byManager[0]['name'])->toBe('Carlos Mendoza')
        ->and($portfolio->byManager[0]['count'])->toBe(2)
        ->and($portfolio->byManager[1]['name'])->toBe('Diego Inactivo')
        ->and($portfolio->byManager[1]['active'])->toBeFalse()
        ->and($portfolio->alertProjects)->toHaveCount(2)
        ->and($portfolio->alertProjects[0]->health)->toBe(HealthStatus::Red)
        ->and($portfolio->alertProjects[1]->health)->toBe(HealthStatus::Amber);

    $onlyRed = $service->build(['salud' => 'red'], $asOf);
    expect($onlyRed->totalProjects)->toBe(3)
        ->and($onlyRed->projects)->toHaveCount(1)
        ->and($onlyRed->projects[0]->project->name)->toBe('Proyecto Rojo');

    $onlyPlanning = $service->build(['fase' => Phase::Planning->value], $asOf);
    expect($onlyPlanning->projects)->toHaveCount(1)
        ->and($onlyPlanning->projects[0]->project->name)->toBe('Proyecto Ámbar');

    $forManagerA = $service->forManager($managerA, $asOf);
    expect($forManagerA)->toHaveCount(2);
});

it('maneja un portafolio vacío con contadores en cero y las 5 fases en cero', function (): void {
    $portfolio = app(PortfolioScorecardService::class)->build();

    expect($portfolio->totalProjects)->toBe(0)
        ->and($portfolio->healthCounts)->toBe(['green' => 0, 'amber' => 0, 'red' => 0])
        ->and($portfolio->byPhase)->toHaveCount(5)
        ->and($portfolio->byManager)->toBe([])
        ->and($portfolio->alertProjects)->toBe([])
        ->and($portfolio->projects)->toBe([]);
});
