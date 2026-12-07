<?php

use App\Data\Evidence;
use App\Exceptions\Phases\DeliverableManagedByArtifact;
use App\Models\User;
use App\Services\DeliverableService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->service = app(DeliverableService::class);
});

function deliverableId($project, string $key): string
{
    return (string) collect($project->fresh()->deliverables)->firstWhere('key', $key)['id'];
}

it('no deja completar a mano los entregables que se completan desde su artefacto (FR-016, R4)', function (string $key, string $artifact): void {
    $project = initiationProject($this->manager);

    expect(fn () => $this->service->complete($project, deliverableId($project, $key), Evidence::link('https://ejemplo.test'), null, $this->manager))
        ->toThrow(DeliverableManagedByArtifact::class, "Este entregable se completa desde {$artifact}.");

    expect(initiationStatuses($project)[$key])->toBe('pending');
})->with([
    ['project_charter', 'el acta de constitución'],
    ['stakeholder_register', 'el registro de interesados'],
    ['sponsor_approval', 'el acta de constitución'],
]);

it('no deja reabrirlos a mano', function (string $key): void {
    $project = initiationProject($this->manager, 'completed');

    expect(fn () => $this->service->reopen($project, deliverableId($project, $key), $this->manager))
        ->toThrow(DeliverableManagedByArtifact::class);

    expect(initiationStatuses($project)[$key])->toBe('completed');
})->with(['project_charter', 'stakeholder_register', 'sponsor_approval']);

it('sigue permitiendo completarlos con completeByKey y reopenByKey (contrato del motor)', function (): void {
    $project = initiationProject($this->manager);

    expect($this->service->completeByKey($project, 'project_charter', Evidence::link('https://ejemplo.test'), $this->manager))->toBeTrue()
        ->and($this->service->reopenByKey($project->fresh(), 'project_charter', $this->manager))->toBeTrue();
});

it('las rutas manuales vuelven con el mensaje del artefacto', function (): void {
    $project = initiationProject($this->manager);

    $this->actingAs($this->manager)
        ->from(route('projects.phase', [$project, 'initiation']))
        ->post(route('deliverables.complete', [$project, deliverableId($project, 'stakeholder_register')]), [
            'evidence_type' => 'link', 'evidence_url' => 'https://ejemplo.test/registro',
        ])
        ->assertSessionHas('error', 'Este entregable se completa desde el registro de interesados.');

    $completed = initiationProject($this->manager, 'completed');
    $this->actingAs($this->manager)
        ->from(route('projects.phase', [$completed, 'initiation']))
        ->post(route('deliverables.reopen', [$completed, deliverableId($completed, 'project_charter')]))
        ->assertSessionHas('error', 'Este entregable se completa desde el acta de constitución.');
});

it('muestra en la pestaña de Inicio el enlace al artefacto en lugar de los botones', function (): void {
    $project = initiationProject($this->manager);

    $this->actingAs($this->manager)
        ->get(route('projects.phase', [$project, 'initiation']))
        ->assertOk()
        ->assertSee('Ir al acta')
        ->assertSee('Ir al registro')
        ->assertSee(route('charter.show', $project), false)
        ->assertDontSee('data-open-dialog="dlg-complete-', false);
});
