<?php

use App\Models\Project;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();
    seedProjectCatalogs();

    $this->superadmin = User::factory()->superadmin()->create();
    $this->managerA = User::factory()->manager()->create(['name' => 'Gerente A']);
    $this->managerB = User::factory()->manager()->create(['name' => 'Gerente B']);
    $this->project = createProjectFor($this->managerA, ['name' => 'Proyecto de A'], $this->superadmin);
});

/**
 * Todas las rutas de contracts/rutas.md que actúan sobre un proyecto concreto.
 *
 * @return list<array{0: string, 1: string}>
 */
function projectScopedRoutes(Project $project): array
{
    $deliverable = $project->deliverables[0]['id'];

    return [
        ['get', route('projects.show', $project)],
        ['get', route('projects.phase', [$project, 'initiation'])],
        ['get', route('projects.edit', $project)],
        ['put', route('projects.update', $project)],
        ['post', route('projects.status', $project)],
        ['post', route('deliverables.complete', [$project, $deliverable])],
        ['post', route('deliverables.reopen', [$project, $deliverable])],
        ['post', route('deliverables.store', $project)],
        ['delete', route('deliverables.destroy', [$project, $deliverable])],
        ['get', route('deliverables.evidence', [$project, $deliverable])],
        ['post', route('phases.approve', $project)],
        ['post', route('phases.retreat', $project)],
        ['get', route('phases.attachment', [$project, 'inexistente'])],
    ];
}

it('responde 403 al gerente B en todas las rutas del proyecto del gerente A (FR-004, SC-002)', function (): void {
    foreach (projectScopedRoutes($this->project) as [$method, $url]) {
        $this->actingAs($this->managerB)
            ->call(strtoupper($method), $url, ['_token' => csrf_token()])
            ->assertForbidden();
    }
});

it('no muestra el proyecto ajeno en el portafolio del gerente B', function (): void {
    $this->actingAs($this->managerB)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertDontSee('Proyecto de A');

    $this->actingAs($this->managerA)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertSee('Proyecto de A');
});

it('quita el acceso al gerente anterior en su siguiente petición tras una reasignación', function (): void {
    $this->actingAs($this->managerA)
        ->get(route('projects.phase', [$this->project, 'initiation']))
        ->assertOk();

    $this->project->update(['manager_id' => (string) $this->managerB->getKey()]);

    $this->actingAs($this->managerA)
        ->get(route('projects.phase', [$this->project, 'initiation']))
        ->assertForbidden();

    $this->actingAs($this->managerB)
        ->get(route('projects.phase', [$this->project, 'initiation']))
        ->assertOk();
});
