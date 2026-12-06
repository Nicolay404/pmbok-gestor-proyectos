<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();
    seedProjectCatalogs();

    $this->superadmin = User::factory()->superadmin()->create();
    $this->manager = User::factory()->manager()->create(['name' => 'Carlos Mendoza']);
});

/**
 * @return array<string, string>
 */
function validProjectPayload(User $manager): array
{
    return [
        'name' => 'Sistema de inventario',
        'description' => 'Control de inventario de laboratorios',
        'planned_start' => now()->toDateString(),
        'planned_end' => now()->addMonths(5)->toDateString(),
        'manager_id' => (string) $manager->getKey(),
    ];
}

it('muestra el formulario de alta con los gerentes activos', function (): void {
    User::factory()->manager()->inactive()->create(['name' => 'Gerente Inactivo']);

    $this->actingAs($this->superadmin)
        ->get(route('projects.create'))
        ->assertOk()
        ->assertSee('Nuevo proyecto')
        ->assertSee('Carlos Mendoza')
        ->assertDontSee('Gerente Inactivo');
});

it('registra un proyecto y lo deja en Inicio y Activo (historia 1, escenario 1)', function (): void {
    $response = $this->actingAs($this->superadmin)
        ->post(route('projects.store'), validProjectPayload($this->manager));

    $project = Project::query()->where('name', 'Sistema de inventario')->first();
    expect($project)->not->toBeNull()
        ->and($project->current_phase)->toBe(Phase::Initiation)
        ->and($project->status)->toBe(ProjectStatus::Active);

    $response->assertRedirect(route('projects.phase', [$project, Phase::Initiation->value]));
});

it('rechaza datos inválidos con el error junto a cada campo (historia 1, escenario 4)', function (array $override, string $field): void {
    $payload = array_merge(validProjectPayload($this->manager), $override);

    $this->actingAs($this->superadmin)
        ->from(route('projects.create'))
        ->post(route('projects.store'), $payload)
        ->assertRedirect(route('projects.create'))
        ->assertSessionHasErrors($field);

    expect(Project::query()->count())->toBe(0);
})->with([
    'nombre vacío' => [['name' => ''], 'name'],
    'fin anterior al inicio' => [['planned_end' => '2000-01-01'], 'planned_end'],
    'gerente inexistente' => [['manager_id' => '65a000000000000000000000'], 'manager_id'],
]);

it('rechaza asignar un gerente inactivo o un Superadmin (FR-003)', function (): void {
    $inactive = User::factory()->manager()->inactive()->create();

    $this->actingAs($this->superadmin)
        ->post(route('projects.store'), array_merge(validProjectPayload($this->manager), ['manager_id' => (string) $inactive->getKey()]))
        ->assertSessionHasErrors('manager_id');

    $this->actingAs($this->superadmin)
        ->post(route('projects.store'), array_merge(validProjectPayload($this->manager), ['manager_id' => (string) $this->superadmin->getKey()]))
        ->assertSessionHasErrors('manager_id');
});

it('impide que un gerente cree o reasigne proyectos (historia 1, escenario 3)', function (): void {
    $this->actingAs($this->manager)->get(route('projects.create'))->assertForbidden();
    $this->actingAs($this->manager)->post(route('projects.store'), validProjectPayload($this->manager))->assertForbidden();

    $project = createProjectFor($this->manager, [], $this->superadmin);

    $this->actingAs($this->manager)->get(route('projects.edit', $project))->assertForbidden();
    $this->actingAs($this->manager)
        ->put(route('projects.update', $project), array_merge(validProjectPayload($this->manager), ['version' => 1]))
        ->assertForbidden();
});

it('reasigna el gerente y lo deja en la auditoría (historia 1, escenario 2)', function (): void {
    $project = createProjectFor($this->manager, [], $this->superadmin);
    $newManager = User::factory()->manager()->create();

    $this->actingAs($this->superadmin)
        ->put(route('projects.update', $project), array_merge(validProjectPayload($newManager), ['version' => 1]))
        ->assertRedirect(route('projects.show', $project));

    expect($project->fresh()->manager_id)->toBe((string) $newManager->getKey())
        ->and(AuditLog::query()->where('action', 'project.manager_changed')->exists())->toBeTrue();

    $this->actingAs($newManager)->get(route('projects.show', $project))->assertRedirect();
    $this->actingAs($this->manager)->get(route('projects.show', $project))->assertForbidden();
});

it('avisa del conflicto si el proyecto cambió mientras se editaba', function (): void {
    $project = createProjectFor($this->manager, [], $this->superadmin);

    $this->actingAs($this->superadmin)
        ->put(route('projects.update', $project), array_merge(validProjectPayload($this->manager), ['version' => 1]));

    $this->actingAs($this->superadmin)
        ->from(route('projects.edit', $project))
        ->put(route('projects.update', $project), array_merge(validProjectPayload($this->manager), ['name' => 'Otro', 'version' => 1]))
        ->assertRedirect(route('projects.edit', $project))
        ->assertSessionHas('error');

    expect($project->fresh()->name)->toBe('Sistema de inventario');
});

it('no permite editar un proyecto cancelado', function (): void {
    $project = Project::factory()->managedBy($this->manager)->withStatus(ProjectStatus::Cancelled)->create();

    $this->actingAs($this->superadmin)->get(route('projects.edit', $project))->assertForbidden();
});
