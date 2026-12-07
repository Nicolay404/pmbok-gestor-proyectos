<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngine;
use Database\Factories\ProjectFactory;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();

    $this->manager = User::factory()->manager()->create();
    $this->project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Planning)->withDeliverables([
        ProjectFactory::deliverable(Phase::Planning, true, 'completed', ['name' => 'Cronograma']),
        ProjectFactory::deliverable(Phase::Execution, true, 'pending', ['name' => 'Kanban']),
    ])->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function optionalPayload(array $overrides = []): array
{
    return array_merge([
        'phase' => 'planning',
        'name' => 'Prototipo navegable',
        'description' => 'Validación temprana con usuarios',
        'domains' => ['delivery', 'stakeholders'],
    ], $overrides);
}

it('añade un opcional a la fase actual o futura sin afectar la regla de avance (FR-008a)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('deliverables.store', $this->project), optionalPayload())
        ->assertRedirect(route('projects.phase', [$this->project, 'planning']));
    $this->actingAs($this->manager)
        ->post(route('deliverables.store', $this->project), optionalPayload(['phase' => 'closing', 'name' => 'Demo final']))
        ->assertRedirect();

    $fresh = $this->project->fresh();
    $added = collect($fresh->deliverables)->firstWhere('name', 'Prototipo navegable');
    expect($added['origin'])->toBe('project')
        ->and($added['mandatory'])->toBeFalse()
        ->and($added['added_by'])->toBe((string) $this->manager->getKey())
        ->and($added['domains'])->toBe(['delivery', 'stakeholders'])
        ->and(collect($fresh->deliverables)->firstWhere('name', 'Demo final'))->not->toBeNull();

    // El opcional pendiente no bloquea el avance.
    expect(app(PhaseEngine::class)->canAdvance($fresh))->toBeTrue();
    expect(AuditLog::query()->where('action', 'deliverable.added')->count())->toBe(2);
});

it('no añade opcionales a fases completadas ni sin dominio', function (): void {
    $this->actingAs($this->manager)
        ->post(route('deliverables.store', $this->project), optionalPayload(['phase' => 'initiation']))
        ->assertSessionHas('error');
    $this->actingAs($this->manager)
        ->post(route('deliverables.store', $this->project), optionalPayload(['domains' => []]))
        ->assertSessionHasErrors('domains');

    expect($this->project->fresh()->deliverables)->toHaveCount(2);
});

it('quita solo los opcionales propios pendientes y lo audita', function (): void {
    $this->actingAs($this->manager)->post(route('deliverables.store', $this->project), optionalPayload());
    $added = collect($this->project->fresh()->deliverables)->firstWhere('name', 'Prototipo navegable');

    $this->actingAs($this->manager)
        ->delete(route('deliverables.destroy', [$this->project, $added['id']]))
        ->assertRedirect();

    expect(collect($this->project->fresh()->deliverables)->firstWhere('name', 'Prototipo navegable'))->toBeNull()
        ->and(AuditLog::query()->where('action', 'deliverable.removed')->exists())->toBeTrue();
});

it('no permite quitar un entregable de la plantilla', function (): void {
    $kanban = collect($this->project->fresh()->deliverables)->firstWhere('name', 'Kanban');

    $this->actingAs($this->manager)
        ->delete(route('deliverables.destroy', [$this->project, $kanban['id']]))
        ->assertSessionHas('error');

    expect($this->project->fresh()->deliverables)->toHaveCount(2);
});
