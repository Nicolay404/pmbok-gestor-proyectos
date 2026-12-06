<?php

use App\Data\ApprovalData;
use App\Enums\Phase;
use App\Exceptions\Phases\StaleProject;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngine;
use Database\Factories\ProjectFactory;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();
});

it('aplica solo uno de dos avances enviados con la misma versión (caso límite de concurrencia)', function (): void {
    $manager = User::factory()->manager()->create();
    $project = Project::factory()->managedBy($manager)->inPhase(Phase::Initiation)->withDeliverables([
        ProjectFactory::deliverable(Phase::Initiation, true, 'completed'),
    ])->create();

    // Dos copias del mismo proyecto, como dos pestañas abiertas a la vez.
    $tabA = Project::query()->find($project->getKey());
    $tabB = Project::query()->find($project->getKey());
    $data = new ApprovalData(true, 'María Torres', 'Sponsor', now()->startOfDay(), 'Aprobado');
    $engine = app(PhaseEngine::class);

    $engine->recordApproval($tabA, $tabA->version, $data, $manager);

    expect(fn () => $engine->recordApproval($tabB, $tabB->version, $data, $manager))
        ->toThrow(StaleProject::class);

    $fresh = $project->fresh();
    expect($fresh->current_phase)->toBe(Phase::Planning)
        ->and(collect($fresh->phase_transitions)->where('type', 'advance'))->toHaveCount(1);
});
