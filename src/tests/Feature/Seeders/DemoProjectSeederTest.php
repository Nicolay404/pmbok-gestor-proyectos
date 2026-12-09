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
    $this->cleanSpec006Collections();
    (new UserSeeder)->run();
    seedProjectCatalogs();
});

it('crea 6 proyectos, uno por fase y uno más en Cierre, repartidos entre los gerentes de demostración (FR-021)', function (): void {
    (new DemoProjectSeeder)->run();

    $projects = Project::all();
    expect($projects)->toHaveCount(6);

    $phases = $projects->map(fn (Project $project): string => $project->current_phase->value)->unique()->sort()->values()->all();
    expect($phases)->toBe(collect(Phase::values())->sort()->values()->all());

    $managerIds = User::query()->whereIn('email', ['gerente1@pmbok.local', 'gerente2@pmbok.local', 'gerente3@pmbok.local'])
        ->get()->map(fn (User $user): string => (string) $user->getKey())->all();
    expect($projects->pluck('manager_id')->unique()->count())->toBe(3)
        ->and(array_diff($projects->pluck('manager_id')->all(), $managerIds))->toBe([]);

    $statuses = $projects->map(fn (Project $project): ProjectStatus => $project->status);
    expect($statuses->filter(fn ($status) => $status === ProjectStatus::Paused))->toHaveCount(1)
        ->and($statuses->filter(fn ($status) => $status === ProjectStatus::Closed))->toHaveCount(1);
});

it('deja un historial coherente con la fase y aprobaciones completas (SC-006)', function (): void {
    (new DemoProjectSeeder)->run();

    foreach (Project::all() as $project) {
        $passed = $project->status === ProjectStatus::Closed
            ? Phase::ordered()
            : array_filter(Phase::ordered(), fn (Phase $phase): bool => $phase->isBefore($project->current_phase));

        $advances = array_values(array_filter($project->phase_transitions, fn (array $item): bool => $item['type'] === 'advance'));
        expect($advances)->toHaveCount(count($passed));

        foreach ($advances as $advance) {
            expect($advance['approver']['name'])->not->toBeEmpty()
                ->and($advance['approver']['role'])->not->toBeEmpty()
                ->and($advance['comment'])->not->toBeEmpty()
                ->and($advance['approved_on'])->not->toBeNull();
        }

        foreach ($passed as $phase) {
            foreach ($project->mandatoryFor($phase) as $deliverable) {
                expect($deliverable['status'])->toBe('completed')
                    ->and($deliverable['evidence']['type'])->toBe('link');
            }
        }
    }
});

it('es idempotente', function (): void {
    (new DemoProjectSeeder)->run();
    (new DemoProjectSeeder)->run();

    expect(Project::query()->count())->toBe(6);
});
