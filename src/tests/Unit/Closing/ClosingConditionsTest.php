<?php

use App\Models\ChangeRequest;
use App\Models\Incident;
use App\Models\Project;
use App\Models\User;
use App\Services\Closing\ClosingConditions;
use App\Services\DeliveryService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = closingProject($this->manager);
    $this->plan = executionPlanFor($this->project);
    $this->package = $this->plan->scope_items[0];
    $this->client = createStakeholderFor($this->project, ['name' => 'María Torres']);

    createTaskFor($this->project, [
        'name' => 'Construir', 'activity_id' => $this->plan->activities[0]['id'], 'status' => 'done', 'progress' => 100,
        'actual_start' => now()->subDays(3)->startOfDay(), 'actual_end' => now()->startOfDay(),
    ]);
});

function closingAcceptDelivery(object $test, ?string $decision = 'accepted'): void
{
    $service = app(DeliveryService::class);
    $service->present($test->project, $test->package['id'], $test->manager);
    $service->decide($test->project, $test->package['id'], $decision, (string) $test->client->getKey(), now(), $decision === 'accepted' ? null : 'No cumple', $test->manager);
}

function closingConditionsFor(Project $project): array
{
    return app(ClosingConditions::class)->forProject($project);
}

it('cumple todas las condiciones con las entregas aceptadas y sin cambios pendientes', function (): void {
    closingAcceptDelivery($this);

    $conditions = closingConditionsFor($this->project);

    expect($conditions['deliveries']['met'])->toBeTrue()
        ->and($conditions['deliveries']['total'])->toBe(1)
        ->and($conditions['deliveries']['accepted'])->toBe(1)
        ->and($conditions['deliveries']['pending'])->toBe([])
        ->and($conditions['changes']['met'])->toBeTrue()
        ->and($conditions['incidents']['open'])->toBe(0)
        ->and($conditions['can_close'])->toBeTrue();
});

it('no cumple la condición de entregas si hay una sin aceptar y enlaza a su pantalla', function (): void {
    $conditions = closingConditionsFor($this->project);

    expect($conditions['deliveries']['met'])->toBeFalse()
        ->and($conditions['deliveries']['pending'])->toHaveCount(1)
        ->and($conditions['deliveries']['pending'][0]['label'])->toContain('Plataforma web')
        ->and($conditions['deliveries']['pending'][0]['status'])->toBe('En trabajo')
        ->and($conditions['deliveries']['link'])->toBe(route('deliveries.index', $this->project))
        ->and($conditions['can_close'])->toBeFalse();
});

it('cuenta como no aceptada una entrega rechazada', function (): void {
    closingAcceptDelivery($this, 'rejected');

    $conditions = closingConditionsFor($this->project);

    expect($conditions['deliveries']['met'])->toBeFalse()
        ->and($conditions['deliveries']['accepted'])->toBe(0);
});

it('no cumple la condición de cambios con una solicitud pendiente y la recalcula al decidirla', function (): void {
    closingAcceptDelivery($this);
    $request = ChangeRequest::factory()->forProject($this->project)->create();

    $conditions = closingConditionsFor($this->project);
    expect($conditions['changes']['met'])->toBeFalse()
        ->and($conditions['changes']['pending'])->toHaveCount(1)
        ->and($conditions['changes']['pending'][0]['code'])->toBe('SC-001')
        ->and($conditions['changes']['link'])->toBe(route('changes.index', $this->project))
        ->and($conditions['can_close'])->toBeFalse();

    $request->update(['status' => 'rejected']);

    expect(closingConditionsFor($this->project)['changes']['met'])->toBeTrue();
});

it('informa los incidentes abiertos como advertencia que no bloquea el cierre', function (): void {
    closingAcceptDelivery($this);
    Incident::factory()->forProject($this->project)->create();

    $conditions = closingConditionsFor($this->project);

    expect($conditions['incidents']['open'])->toBe(1)
        ->and($conditions['incidents']['warning'])->toBeTrue()
        ->and($conditions['incidents']['link'])->toBe(route('incidents.index', $this->project))
        ->and($conditions['can_close'])->toBeTrue();
});

it('considera cumplida la condición de entregas cuando el proyecto no tiene entregables', function (): void {
    $project = closingProject(User::factory()->manager()->create());

    $conditions = closingConditionsFor($project);

    expect($conditions['deliveries']['met'])->toBeTrue()
        ->and($conditions['deliveries']['total'])->toBe(0);
});
