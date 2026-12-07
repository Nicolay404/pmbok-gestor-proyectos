<?php

use App\Enums\CharterStatus;
use App\Enums\HealthStatus;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\ProjectScorecardService;
use Database\Factories\ProjectFactory;
use Database\Seeders\ProjectStatusSeeder;
use Illuminate\Support\Carbon;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    $this->seed(ProjectStatusSeeder::class);
});

it('calcula entregables obligatorios, opcionales, totales del proyecto y avance sin duplicar lógica', function (): void {
    $manager = User::factory()->manager()->create();
    $asOf = Carbon::parse('2026-12-15 12:00:00');

    $project = Project::factory()
        ->managedBy($manager)
        ->inPhase(Phase::Planning)
        ->withDeliverables([
            ProjectFactory::deliverable(Phase::Initiation, true, 'completed', ['name' => 'Acta', 'order' => 1]),
            ProjectFactory::deliverable(Phase::Planning, true, 'completed', ['name' => 'Cronograma', 'order' => 1]),
            ProjectFactory::deliverable(Phase::Planning, true, 'pending', ['name' => 'Presupuesto', 'order' => 2]),
            ProjectFactory::deliverable(Phase::Planning, false, 'pending', ['name' => 'Matriz opcional', 'order' => 3]),
            ProjectFactory::deliverable(Phase::Execution, true, 'pending', ['name' => 'Entregable futuro', 'order' => 1]),
        ])
        ->create([
            'created_at' => Carbon::parse('2026-12-10 09:00:00'),
            'planned_end' => Carbon::parse('2027-06-01'),
        ]);

    $scorecard = app(ProjectScorecardService::class)->forProject($project, $manager, null, $asOf);

    expect($scorecard->currentPhase)->toBe(Phase::Planning)
        ->and($scorecard->lifecycleProgressPercent)->toBe(20)
        ->and($scorecard->mandatoryTotal)->toBe(2)
        ->and($scorecard->mandatoryCompleted)->toBe(1)
        ->and($scorecard->mandatoryPending)->toBe(1)
        ->and($scorecard->mandatoryCompletionPercent)->toBe(50.0)
        ->and($scorecard->optionalTotal)->toBe(1)
        ->and($scorecard->optionalCompleted)->toBe(0)
        ->and($scorecard->optionalPending)->toBe(1)
        ->and($scorecard->projectDeliverablesTotal)->toBe(5)
        ->and($scorecard->projectDeliverablesCompleted)->toBe(2)
        ->and($scorecard->projectDeliverablesPending)->toBe(3)
        ->and($scorecard->canAdvance)->toBeFalse()
        ->and($scorecard->health)->toBe(HealthStatus::Green)
        ->and(count($scorecard->pendingDeliverables))->toBe(2)
        ->and($scorecard->pendingDeliverables[0]['name'])->toBe('Presupuesto');
});

it('evita divisiones por cero cuando la fase actual no tiene entregables obligatorios y permite avanzar', function (): void {
    $manager = User::factory()->manager()->create();

    $project = Project::factory()
        ->managedBy($manager)
        ->inPhase(Phase::Initiation)
        ->withDeliverables([])
        ->create([
            'planned_end' => now()->addMonths(3),
        ]);

    $scorecard = app(ProjectScorecardService::class)->forProject($project, $manager);

    expect($scorecard->mandatoryTotal)->toBe(0)
        ->and($scorecard->mandatoryCompletionPercent)->toBe(100.0)
        ->and($scorecard->canAdvance)->toBeTrue();
});

it('incluye resumen del acta de constitución cuando existe y devuelve null si no existe', function (): void {
    $manager = User::factory()->manager()->create();
    $project = Project::factory()->managedBy($manager)->create(['planned_end' => now()->addMonths(4)]);

    $service = app(ProjectScorecardService::class);
    expect($service->forProject($project, $manager)->charterSummary)->toBeNull();

    $sponsor = Stakeholder::factory()->forProject($project)->create(['name' => 'María Torres', 'role' => 'Sponsor']);
    ProjectCharter::factory()->forProject($project)->create([
        'status' => CharterStatus::Approved->value,
        'sponsor_id' => (string) $sponsor->getKey(),
        'preliminary_budget_cents' => 4_500_000,
    ]);

    $summary = $service->forProject($project, $manager)->charterSummary;

    expect($summary)->not->toBeNull()
        ->and($summary['status_label'])->toBe('Aprobada')
        ->and($summary['sponsor_name'])->toBe('María Torres')
        ->and($summary['budget_formatted'])->toContain('45');
});

it('calcula 100 por ciento de avance del ciclo de vida en un proyecto cerrado', function (): void {
    $manager = User::factory()->manager()->create();
    $closed = Project::factory()
        ->managedBy($manager)
        ->inPhase(Phase::Closing)
        ->withStatus(ProjectStatus::Closed)
        ->create();

    $scorecard = app(ProjectScorecardService::class)->forProject($closed, $manager);

    expect($scorecard->lifecycleProgressPercent)->toBe(100)
        ->and($scorecard->canAdvance)->toBeFalse();
});
