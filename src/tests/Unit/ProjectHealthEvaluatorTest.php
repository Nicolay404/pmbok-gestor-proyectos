<?php

use App\Enums\HealthStatus;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Enums\TransitionType;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectHealthEvaluator;
use Database\Factories\ProjectFactory;
use Illuminate\Support\Carbon;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
});

it('calcula días en fase desde la creación cuando permanece en Inicio y nunca devuelve negativos', function (): void {
    $manager = User::factory()->manager()->create();
    $asOf = Carbon::parse('2026-12-20 12:00:00');

    $project = Project::factory()->managedBy($manager)->inPhase(Phase::Initiation)->create([
        'created_at' => Carbon::parse('2026-12-10 09:00:00'),
        'planned_end' => Carbon::parse('2027-06-01'),
    ]);

    $evaluator = new ProjectHealthEvaluator;
    $duration = $evaluator->daysInCurrentPhase($project, $asOf);

    expect($duration['days'])->toBe(10);

    $futureProject = Project::factory()->managedBy($manager)->inPhase(Phase::Initiation)->create([
        'created_at' => Carbon::parse('2026-12-25 09:00:00'),
        'planned_end' => Carbon::parse('2027-06-01'),
    ]);

    expect($evaluator->daysInCurrentPhase($futureProject, $asOf)['days'])->toBe(0);
});

it('calcula días desde la última transición de avance o retroceso e ignora rechazos', function (): void {
    $manager = User::factory()->manager()->create();
    $asOf = Carbon::parse('2026-12-30 10:00:00');

    $project = Project::factory()->managedBy($manager)->inPhase(Phase::Planning)->create([
        'created_at' => Carbon::parse('2026-11-01 08:00:00'),
        'planned_end' => Carbon::parse('2027-06-01'),
        'phase_transitions' => [
            [
                'id' => (string) new ObjectId,
                'type' => TransitionType::Advance->value,
                'from_phase' => Phase::Initiation->value,
                'to_phase' => Phase::Planning->value,
                'recorded_at' => new UTCDateTime(Carbon::parse('2026-12-18 15:00:00')),
            ],
            [
                'id' => (string) new ObjectId,
                'type' => TransitionType::Rejection->value,
                'from_phase' => Phase::Planning->value,
                'to_phase' => Phase::Planning->value,
                'recorded_at' => new UTCDateTime(Carbon::parse('2026-12-28 15:00:00')),
            ],
        ],
    ]);

    $evaluator = new ProjectHealthEvaluator;
    $result = $evaluator->evaluate($project, $manager, $asOf);

    expect($result['days'])->toBe(12)
        ->and($result['health'])->toBe(HealthStatus::Amber)
        ->and(collect($result['alerts'])->pluck('code')->all())->toContain('recent_rejection');
});

it('aplica exactamente los umbrales de 14, 15, 29 y 30 días en fase con obligatorios pendientes', function (int $days, HealthStatus $expected): void {
    $manager = User::factory()->manager()->create();
    $asOf = Carbon::parse('2026-12-31 12:00:00');

    $project = Project::factory()
        ->managedBy($manager)
        ->inPhase(Phase::Initiation)
        ->withDeliverables([
            ProjectFactory::deliverable(Phase::Initiation, true, 'pending'),
        ])
        ->create([
            'created_at' => $asOf->copy()->subDays($days),
            'planned_end' => Carbon::parse('2027-06-01'),
        ]);

    $result = (new ProjectHealthEvaluator)->evaluate($project, $manager, $asOf);

    expect($result['days'])->toBe($days)
        ->and($result['health'])->toBe($expected);
})->with([
    '14 días (verde)' => [14, HealthStatus::Green],
    '15 días (ámbar)' => [15, HealthStatus::Amber],
    '29 días (ámbar)' => [29, HealthStatus::Amber],
    '30 días (rojo)' => [30, HealthStatus::Red],
]);

it('marca verde si lleva 35 días en fase pero ya no tiene obligatorios pendientes', function (): void {
    $manager = User::factory()->manager()->create();
    $asOf = Carbon::parse('2026-12-31 12:00:00');

    $project = Project::factory()
        ->managedBy($manager)
        ->inPhase(Phase::Initiation)
        ->withDeliverables([
            ProjectFactory::deliverable(Phase::Initiation, true, 'completed'),
        ])
        ->create([
            'created_at' => $asOf->copy()->subDays(35),
            'planned_end' => Carbon::parse('2027-06-01'),
        ]);

    $result = (new ProjectHealthEvaluator)->evaluate($project, $manager, $asOf);

    expect($result['health'])->toBe(HealthStatus::Green)
        ->and($result['alerts'])->toBe([]);
});

it('evalúa rojo ante fecha vencida, gerente desactivado o proyecto cancelado y ámbar en pausa o próximo a vencer', function (): void {
    $activeManager = User::factory()->manager()->create();
    $inactiveManager = User::factory()->manager()->inactive()->create();
    $asOf = Carbon::parse('2026-12-20 12:00:00');
    $evaluator = new ProjectHealthEvaluator;

    $overdue = Project::factory()->managedBy($activeManager)->create([
        'created_at' => $asOf->copy()->subDays(5),
        'planned_end' => Carbon::parse('2026-12-19'),
    ]);
    expect($evaluator->evaluate($overdue, $activeManager, $asOf)['health'])->toBe(HealthStatus::Red);

    $nearEnd = Project::factory()->managedBy($activeManager)->create([
        'created_at' => $asOf->copy()->subDays(5),
        'planned_end' => Carbon::parse('2026-12-27'),
    ]);
    expect($evaluator->evaluate($nearEnd, $activeManager, $asOf)['health'])->toBe(HealthStatus::Amber);

    $paused = Project::factory()->managedBy($activeManager)->withStatus(ProjectStatus::Paused)->create([
        'created_at' => $asOf->copy()->subDays(5),
        'planned_end' => Carbon::parse('2027-06-01'),
    ]);
    expect($evaluator->evaluate($paused, $activeManager, $asOf)['health'])->toBe(HealthStatus::Amber);

    $withInactiveManager = Project::factory()->managedBy($inactiveManager)->create([
        'created_at' => $asOf->copy()->subDays(5),
        'planned_end' => Carbon::parse('2027-06-01'),
    ]);
    expect($evaluator->evaluate($withInactiveManager, $inactiveManager, $asOf)['health'])->toBe(HealthStatus::Red);

    $cancelled = Project::factory()->managedBy($activeManager)->withStatus(ProjectStatus::Cancelled)->create([
        'created_at' => $asOf->copy()->subDays(5),
        'planned_end' => Carbon::parse('2027-06-01'),
    ]);
    expect($evaluator->evaluate($cancelled, $activeManager, $asOf)['health'])->toBe(HealthStatus::Red);
});

it('congela los días en fase y reporta verde sin alertas en proyectos cerrados formalmente', function (): void {
    $manager = User::factory()->manager()->create();
    $asOf = Carbon::parse('2027-05-01 12:00:00');

    $closed = Project::factory()
        ->managedBy($manager)
        ->inPhase(Phase::Closing)
        ->withStatus(ProjectStatus::Closed)
        ->create([
            'created_at' => Carbon::parse('2026-01-01 08:00:00'),
            'planned_end' => Carbon::parse('2026-12-31'),
            'phase_transitions' => [
                [
                    'id' => (string) new ObjectId,
                    'type' => TransitionType::Advance->value,
                    'from_phase' => Phase::MonitoringControl->value,
                    'to_phase' => Phase::Closing->value,
                    'recorded_at' => new UTCDateTime(Carbon::parse('2026-12-01 08:00:00')),
                ],
                [
                    'id' => (string) new ObjectId,
                    'type' => TransitionType::Advance->value,
                    'from_phase' => Phase::Closing->value,
                    'to_phase' => Phase::Closing->value,
                    'recorded_at' => new UTCDateTime(Carbon::parse('2026-12-11 08:00:00')),
                ],
            ],
        ]);

    $result = (new ProjectHealthEvaluator)->evaluate($closed, $manager, $asOf);

    expect($result['days'])->toBe(10)
        ->and($result['health'])->toBe(HealthStatus::Green)
        ->and($result['alerts'])->toBe([]);
});
