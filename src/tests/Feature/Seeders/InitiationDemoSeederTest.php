<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use Database\Seeders\DemoProjectSeeder;
use Database\Seeders\InitiationDemoSeeder;
use Database\Seeders\UserSeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    (new UserSeeder)->run();
    seedProjectCatalogs();
});

it('deja a cada proyecto que pasó de Inicio con interesados, acta aprobada y pasos ligados a un interesado (FR-021)', function (): void {
    (new DemoProjectSeeder)->run();

    foreach (Project::all() as $project) {
        $stakeholders = Stakeholder::query()->where('project_id', $project->getKey())->get();
        $charter = ProjectCharter::query()->where('project_id', $project->getKey())->firstOrFail();

        expect($stakeholders->count())->toBeGreaterThanOrEqual(3)
            ->and($stakeholders->map(fn (Stakeholder $stakeholder): string => $stakeholder->quadrant->value)->unique()->count())->toBe(4)
            ->and($charter->sponsor_id)->not->toBeNull();

        if ($project->current_phase === Phase::Initiation && $project->status !== ProjectStatus::Closed) {
            expect($charter->isApproved())->toBeFalse()
                ->and(initiationStatuses($project)['stakeholder_register'])->toBe('completed')
                ->and(initiationStatuses($project)['project_charter'])->toBe('pending');

            continue;
        }

        expect($charter->isApproved())->toBeTrue();
        foreach ($project->phase_transitions as $transition) {
            if ($transition['type'] === 'advance') {
                expect($transition['approver']['stakeholder_id'])->toBeIn($stakeholders->map(fn ($s) => (string) $s->getKey())->all());
            }
        }
    }
});

it('completa los proyectos de demostración ya sembrados sin duplicar (R11)', function (): void {
    (new DemoProjectSeeder)->run();
    $stakeholders = Stakeholder::query()->count();
    $charters = ProjectCharter::query()->count();

    // Simula una base sembrada antes de la spec 004.
    Stakeholder::query()->delete();
    ProjectCharter::query()->delete();

    (new InitiationDemoSeeder)->run();
    (new InitiationDemoSeeder)->run();

    expect(Stakeholder::query()->count())->toBe($stakeholders)
        ->and(ProjectCharter::query()->count())->toBe($charters);

    $closed = Project::query()->where('status', ProjectStatus::Closed->value)->firstOrFail();
    expect(ProjectCharter::query()->where('project_id', $closed->getKey())->firstOrFail()->isApproved())->toBeTrue();
});
