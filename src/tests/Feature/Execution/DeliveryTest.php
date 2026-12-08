<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\DeliveryItem;
use App\Models\Project;
use App\Models\QualityCriterion;
use App\Models\Task;
use App\Models\User;
use App\Services\ExecutionProgress;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec007Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = executionProject($this->manager);
    $this->plan = executionPlanFor($this->project);
    $this->member = createMemberFor($this->project, ['name' => 'Ana Paredes']);
    $this->package = $this->plan->scope_items[0];
    $this->story = $this->plan->scope_items[1];
    $this->build = $this->plan->activities[0];
    $this->client = createStakeholderFor($this->project, ['name' => 'María Torres']);

    $this->doneTask = createTaskFor($this->project, ['name' => 'Construir', 'activity_id' => $this->build['id'], 'status' => 'done', 'progress' => 100, 'actual_start' => now()->subDays(3)->startOfDay(), 'actual_end' => now()->startOfDay()]);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function deliveryDecisionPayload(string $stakeholderId, array $overrides = []): array
{
    return array_merge([
        'decision' => 'accepted',
        'stakeholder_id' => $stakeholderId,
        'decided_on' => now()->toDateString(),
        'reason' => '',
    ], $overrides);
}

function deliveryOf(Project $project, string $scopeItemId): ?DeliveryItem
{
    return DeliveryItem::query()->where('project_id', (string) $project->getKey())->where('scope_item_id', $scopeItemId)->first();
}

function presentDelivery(object $test, string $scopeItemId): void
{
    $test->actingAs($test->manager)->post(route('deliveries.present', [$test->project, $scopeItemId]))->assertSessionHas('status');
}

it('lista como entregables el paquete con tareas y no los elementos sin tareas, en estado "En trabajo"', function (): void {
    $this->actingAs($this->manager)->get(route('deliveries.index', $this->project))
        ->assertOk()->assertSee('Entregables')->assertSee('Plataforma web')->assertSee('En trabajo')->assertDontSee('Consultar horarios');
});

it('rechaza presentar con tareas sin terminar e indica cuáles faltan (FR-014)', function (): void {
    createTaskFor($this->project, ['name' => 'Documentar la API', 'activity_id' => $this->build['id'], 'status' => 'in_progress', 'progress' => 40]);

    $this->actingAs($this->manager)->post(route('deliveries.present', [$this->project, $this->package['id']]))
        ->assertSessionHas('error', 'Faltan tareas por terminar para presentar el entregable: Documentar la API.');

    expect(deliveryOf($this->project, $this->package['id']))->toBeNull();
});

it('presenta el entregable, guarda el evento y muestra sus criterios de calidad (FR-015)', function (): void {
    QualityCriterion::query()->create([
        'project_id' => (string) $this->project->getKey(), 'scope_item_id' => $this->package['id'],
        'description' => 'Cobertura mínima del 80 %', 'metric' => 'Cobertura', 'verification_method' => 'Reporte de pruebas',
    ]);

    presentDelivery($this, $this->package['id']);

    $delivery = deliveryOf($this->project, $this->package['id']);
    expect($delivery->status->value)->toBe('presented')
        ->and($delivery->history)->toHaveCount(1)
        ->and($delivery->history[0]['kind'])->toBe('presented')
        ->and($delivery->history[0]['by'])->toBe((string) $this->manager->getKey());

    $this->actingAs($this->manager)->get(route('deliveries.index', $this->project))
        ->assertSee('Presentado')->assertSee('Cobertura mínima del 80 %');
});

it('repetir la presentación no duplica el evento', function (): void {
    presentDelivery($this, $this->package['id']);
    presentDelivery($this, $this->package['id']);

    expect(deliveryOf($this->project, $this->package['id'])->history)->toHaveCount(1);
});

it('acepta con un interesado activo y deja la fecha y el nombre en el historial', function (): void {
    presentDelivery($this, $this->package['id']);

    $this->actingAs($this->manager)
        ->post(route('deliveries.decide', [$this->project, $this->package['id']]), deliveryDecisionPayload((string) $this->client->getKey()))
        ->assertSessionHas('status');

    $delivery = deliveryOf($this->project, $this->package['id']);
    $event = $delivery->history[1];

    expect($delivery->status->value)->toBe('accepted')
        ->and($event['kind'])->toBe('accepted')
        ->and($event['stakeholder'])->toBe(['id' => (string) $this->client->getKey(), 'name' => 'María Torres'])
        ->and($event['on'])->toBe(now()->toDateString());
});

describe('rechazo', function (): void {
    it('exige un motivo', function (): void {
        presentDelivery($this, $this->package['id']);

        $this->actingAs($this->manager)
            ->post(route('deliveries.decide', [$this->project, $this->package['id']]), deliveryDecisionPayload((string) $this->client->getKey(), ['decision' => 'rejected']))
            ->assertSessionHasErrors('reason');

        expect(deliveryOf($this->project, $this->package['id'])->status->value)->toBe('presented');
    });

    it('vuelve a "En trabajo", reabre las tareas Hechas con avance 99 y conserva horas y costos (FR-016)', function (): void {
        createWorkLogFor($this->doneTask, ['hours' => 3.0, 'amount_cents' => 4500]);
        presentDelivery($this, $this->package['id']);

        $this->actingAs($this->manager)
            ->post(route('deliveries.decide', [$this->project, $this->package['id']]), deliveryDecisionPayload((string) $this->client->getKey(), ['decision' => 'rejected', 'reason' => 'Falta la guía de uso.']))
            ->assertSessionHas('status');

        $delivery = deliveryOf($this->project, $this->package['id']);
        $task = $this->doneTask->fresh();

        expect($delivery->status->value)->toBe('in_progress')
            ->and($delivery->history[1]['kind'])->toBe('rejected')
            ->and($delivery->history[1]['reason'])->toBe('Falta la guía de uso.')
            ->and($task->status->value)->toBe('in_progress')
            ->and($task->progress)->toBe(99)
            ->and($task->actual_end)->toBeNull()
            ->and(app(ExecutionProgress::class)->forProject($this->project)['tasks'][(string) $task->getKey()]['actual_cost_cents'])->toBe(4500);
    });

    it('repetir el rechazo no duplica el evento y termina de reabrir las tareas que quedaron Hechas', function (): void {
        presentDelivery($this, $this->package['id']);
        $payload = deliveryDecisionPayload((string) $this->client->getKey(), ['decision' => 'rejected', 'reason' => 'Falta la guía de uso.']);
        $this->actingAs($this->manager)->post(route('deliveries.decide', [$this->project, $this->package['id']]), $payload);

        // Simula un fallo a mitad del rechazo: la tarea quedó "Hecha" otra vez.
        $this->doneTask->update(['status' => 'done', 'progress' => 100, 'actual_end' => now()->startOfDay()]);

        $this->actingAs($this->manager)->post(route('deliveries.decide', [$this->project, $this->package['id']]), $payload)->assertSessionHas('status');

        expect(deliveryOf($this->project, $this->package['id'])->history)->toHaveCount(2)
            ->and($this->doneTask->fresh()->status->value)->toBe('in_progress')
            ->and($this->doneTask->fresh()->progress)->toBe(99);
    });

    it('permite presentar y rechazar de nuevo con eventos distintos', function (): void {
        $payload = deliveryDecisionPayload((string) $this->client->getKey(), ['decision' => 'rejected', 'reason' => 'Falta la guía de uso.']);

        foreach ([1, 2] as $round) {
            presentDelivery($this, $this->package['id']);
            $this->actingAs($this->manager)->post(route('deliveries.decide', [$this->project, $this->package['id']]), $payload)->assertSessionHas('status');
            $this->doneTask->fresh()->update(['status' => 'done', 'progress' => 100, 'actual_end' => now()->startOfDay()]);
        }

        $ids = array_column(deliveryOf($this->project, $this->package['id'])->history, 'id');
        expect($ids)->toHaveCount(4)->and(array_unique($ids))->toHaveCount(4);
    });
});

describe('decisión', function (): void {
    it('exige que el entregable esté presentado', function (): void {
        $this->actingAs($this->manager)
            ->post(route('deliveries.decide', [$this->project, $this->package['id']]), deliveryDecisionPayload((string) $this->client->getKey()))
            ->assertSessionHas('error');

        expect(deliveryOf($this->project, $this->package['id']))->toBeNull();
    });

    it('el interesado debe ser activo y del proyecto, y la fecha no futura', function (): void {
        presentDelivery($this, $this->package['id']);
        $inactive = createStakeholderFor($this->project, ['status' => 'inactive', 'deactivated_on' => now()->subDay()->startOfDay(), 'deactivation_reason' => 'Dejó la empresa']);
        $foreign = createStakeholderFor(executionProject($this->manager));

        foreach ([$inactive, $foreign] as $stakeholder) {
            $this->actingAs($this->manager)
                ->post(route('deliveries.decide', [$this->project, $this->package['id']]), deliveryDecisionPayload((string) $stakeholder->getKey()))
                ->assertSessionHasErrors('stakeholder_id');
        }

        $this->actingAs($this->manager)
            ->post(route('deliveries.decide', [$this->project, $this->package['id']]), deliveryDecisionPayload((string) $this->client->getKey(), ['decided_on' => '2999-01-01']))
            ->assertSessionHasErrors('decided_on');

        expect(deliveryOf($this->project, $this->package['id'])->status->value)->toBe('presented');
    });
});

describe('cambios en las tareas del entregable', function (): void {
    it('mover una tarea de un entregable presentado lo devuelve a "En trabajo" con un evento returned (FR-025)', function (): void {
        presentDelivery($this, $this->package['id']);

        $this->actingAs($this->manager)->patch(route('tasks.move', [$this->project, $this->doneTask]), ['status' => 'in_progress', 'progress' => 50])->assertSessionHas('status');

        $delivery = deliveryOf($this->project, $this->package['id']);
        expect($delivery->status->value)->toBe('in_progress')
            ->and($delivery->history[1]['kind'])->toBe('returned')
            ->and($delivery->history[1]['by'])->toBe((string) $this->manager->getKey())
            ->and($delivery->history[1]['reason'])->toContain('Construir');
    });

    it('añadir o eliminar una tarea de un entregable presentado también lo devuelve', function (): void {
        presentDelivery($this, $this->package['id']);
        $extra = createTaskFor($this->project, ['name' => 'Extra', 'activity_id' => $this->build['id']]);
        // Una tarea creada fuera del servicio no avisa: se prueba el alta por la ruta.
        $this->actingAs($this->manager)->post(route('tasks.store', $this->project), [
            'name' => 'Nueva', 'assignee_id' => (string) $this->member->getKey(), 'planned_start' => now()->toDateString(),
            'planned_end' => now()->addDays(3)->toDateString(), 'activity_id' => $this->build['id'], 'backlog_item_id' => '',
        ])->assertSessionHas('status');

        expect(deliveryOf($this->project, $this->package['id'])->status->value)->toBe('in_progress');

        $this->doneTask->update(['status' => 'done', 'progress' => 100]);
        Task::query()->where('name', 'Nueva')->update(['status' => 'done', 'progress' => 100]);
        $extra->update(['status' => 'done', 'progress' => 100]);
        presentDelivery($this, $this->package['id']);

        $this->actingAs($this->manager)->delete(route('tasks.destroy', [$this->project, $extra]))->assertSessionHas('status');

        expect(deliveryOf($this->project, $this->package['id'])->status->value)->toBe('in_progress');
    });

    it('rechaza mover o eliminar una tarea de un entregable aceptado (DeliveryAccepted)', function (): void {
        presentDelivery($this, $this->package['id']);
        $this->actingAs($this->manager)->post(route('deliveries.decide', [$this->project, $this->package['id']]), deliveryDecisionPayload((string) $this->client->getKey()));

        $this->actingAs($this->manager)->patch(route('tasks.move', [$this->project, $this->doneTask]), ['status' => 'in_progress', 'progress' => 10])
            ->assertSessionHas('error', 'Ese entregable ya fue aceptado por el cliente: no se pueden mover sus tareas.');
        $this->actingAs($this->manager)->delete(route('tasks.destroy', [$this->project, $this->doneTask]))->assertSessionHas('error');
        $this->actingAs($this->manager)->post(route('tasks.store', $this->project), [
            'name' => 'Tarde', 'assignee_id' => (string) $this->member->getKey(), 'planned_start' => now()->toDateString(),
            'planned_end' => now()->addDays(3)->toDateString(), 'activity_id' => $this->build['id'], 'backlog_item_id' => '',
        ])->assertSessionHas('error');

        expect($this->doneTask->fresh()->status->value)->toBe('done')
            ->and(Task::query()->where('name', 'Tarde')->exists())->toBeFalse()
            ->and(deliveryOf($this->project, $this->package['id'])->status->value)->toBe('accepted');
    });
});

it('audita cada presentación y decisión (FR-021)', function (): void {
    presentDelivery($this, $this->package['id']);
    $this->actingAs($this->manager)->post(route('deliveries.decide', [$this->project, $this->package['id']]), deliveryDecisionPayload((string) $this->client->getKey()));

    $accepted = AuditLog::query()->where('action', 'delivery.accepted')->firstOrFail();

    expect(AuditLog::query()->where('action', 'delivery.presented')->exists())->toBeTrue()
        ->and($accepted->before['status'])->toBe('presented')
        ->and($accepted->after['status'])->toBe('accepted');
});

describe('permisos', function (): void {
    it('responde 404 si {delivery} no es un entregable del proyecto', function (): void {
        $this->actingAs($this->manager)->post(route('deliveries.present', [$this->project, $this->story['id']]))->assertNotFound();
        $this->actingAs($this->manager)->post(route('deliveries.decide', [$this->project, 'no-existe']), deliveryDecisionPayload((string) $this->client->getKey()))->assertNotFound();
    });

    it('responde 403 al Superadmin y a un gerente ajeno en las escrituras', function (): void {
        foreach ([User::factory()->superadmin()->create(), User::factory()->manager()->create()] as $user) {
            $this->actingAs($user)->post(route('deliveries.present', [$this->project, $this->package['id']]))->assertForbidden();
            $this->actingAs($user)->post(route('deliveries.decide', [$this->project, $this->package['id']]), deliveryDecisionPayload((string) $this->client->getKey()))->assertForbidden();
        }

        expect(deliveryOf($this->project, $this->package['id']))->toBeNull();
    });

    it('responde 403 con el proyecto no Activo o fuera de Ejecución y Seguimiento', function (): void {
        foreach ([[ProjectStatus::Paused, Phase::Execution], [ProjectStatus::Active, Phase::Planning]] as [$status, $phase]) {
            $other = executionProject($this->manager, [], $status, $phase);
            $plan = executionPlanFor($other);
            createTaskFor($other, ['activity_id' => $plan->activities[0]['id'], 'status' => 'done', 'progress' => 100]);

            $this->actingAs($this->manager)->post(route('deliveries.present', [$other, $plan->scope_items[0]['id']]))->assertForbidden();
        }
    });
});
