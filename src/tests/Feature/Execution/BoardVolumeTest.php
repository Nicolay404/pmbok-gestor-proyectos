<?php

use App\Models\Task;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

it('genera el tablero con 200 tareas en menos de 2 s y con un solo diálogo de edición (SC-003)', function (): void {
    $this->cleanSpec007Collections();
    seedProjectCatalogs();

    $manager = User::factory()->manager()->create();
    $project = executionProject($manager);
    executionPlanFor($project);
    $member = createMemberFor($project);
    $assignee = ['type' => 'team_member', 'id' => (string) $member->getKey(), 'name' => $member->name];

    Task::factory()->forProject($project)->count(200)->create(['assignee' => $assignee]);

    $this->actingAs($manager)->get(route('tasks.index', $project))->assertOk();

    $start = microtime(true);
    $html = $this->actingAs($manager)->get(route('tasks.index', $project))->assertOk()->getContent();
    $elapsed = microtime(true) - $start;

    expect($elapsed)->toBeLessThan(2.0)
        ->and(substr_count($html, '<dialog'))->toBeLessThanOrEqual(2);
});
