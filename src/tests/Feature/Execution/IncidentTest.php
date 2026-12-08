<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Incident;
use App\Models\IncidentDeclaration;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec007Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = executionProject($this->manager);
    $this->member = createMemberFor($this->project, ['name' => 'Ana Paredes']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function incidentPayload(TeamMember $member, array $overrides = []): array
{
    return array_merge([
        'title' => 'La API de horarios falla',
        'description' => 'Responde 500 en horas pico.',
        'priority' => 'high',
        'assignee_id' => (string) $member->getKey(),
        'reported_on' => now()->toDateString(),
        'task_id' => '',
    ], $overrides);
}

function incidentsOf(Project $project): array
{
    return Incident::query()->where('project_id', (string) $project->getKey())->orderBy('created_at')->get()->all();
}

it('crea un incidente "Abierto" con la fecha de reporte y el responsable copiado (FR-011)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('incidents.store', $this->project), incidentPayload($this->member))
        ->assertRedirect(route('incidents.index', $this->project))
        ->assertSessionHas('status');

    $incident = incidentsOf($this->project)[0];
    expect($incident->title)->toBe('La API de horarios falla')
        ->and($incident->status->value)->toBe('open')
        ->and($incident->priority->value)->toBe('high')
        ->and($incident->reported_on->toDateString())->toBe(now()->toDateString())
        ->and($incident->resolved_on)->toBeNull()
        ->and($incident->assignee)->toBe(['type' => 'team_member', 'id' => (string) $this->member->getKey(), 'name' => 'Ana Paredes']);
});

it('valida título, prioridad, fecha no futura y longitudes junto al campo', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->post(route('incidents.store', $this->project), incidentPayload($this->member, $overrides))
        ->assertSessionHasErrors($field);

    expect(incidentsOf($this->project))->toBeEmpty();
})->with([
    'sin título' => [['title' => ''], 'title'],
    'título largo' => [['title' => str_repeat('a', 161)], 'title'],
    'descripción larga' => [['description' => str_repeat('a', 2001)], 'description'],
    'prioridad desconocida' => [['priority' => 'urgent'], 'priority'],
    'fecha futura' => [['reported_on' => '2999-01-01'], 'reported_on'],
    'sin responsable' => [['assignee_id' => ''], 'assignee_id'],
]);

it('solo acepta como responsable a un miembro activo del proyecto', function (): void {
    $gone = createMemberFor($this->project, ['left_on' => now()->subDay()->startOfDay()]);
    $foreign = createMemberFor(executionProject($this->manager));

    foreach ([$gone, $foreign] as $member) {
        $this->actingAs($this->manager)
            ->post(route('incidents.store', $this->project), incidentPayload($member))
            ->assertSessionHasErrors('assignee_id');
    }

    expect(incidentsOf($this->project))->toBeEmpty();
});

it('la tarea afectada debe ser del proyecto', function (): void {
    $own = createTaskFor($this->project);
    $foreign = createTaskFor(executionProject($this->manager));

    $this->actingAs($this->manager)->post(route('incidents.store', $this->project), incidentPayload($this->member, ['task_id' => (string) $foreign->getKey()]))->assertSessionHasErrors('task_id');
    $this->actingAs($this->manager)->post(route('incidents.store', $this->project), incidentPayload($this->member, ['task_id' => (string) $own->getKey()]))->assertSessionHasNoErrors();

    expect(incidentsOf($this->project)[0]->task_id)->toBe((string) $own->getKey());
});

it('edita un incidente sin cambiar su estado', function (): void {
    $incident = createIncidentFor($this->project);

    $this->actingAs($this->manager)
        ->put(route('incidents.update', [$this->project, $incident]), incidentPayload($this->member, ['title' => 'Renombrado', 'priority' => 'critical']))
        ->assertSessionHas('status');

    expect($incident->fresh()->title)->toBe('Renombrado')
        ->and($incident->fresh()->priority->value)->toBe('critical')
        ->and($incident->fresh()->status->value)->toBe('open');
});

describe('estado', function (): void {
    it('exige la resolución para pasar a "Resuelto" y fija la fecha de resolución', function (): void {
        $incident = createIncidentFor($this->project);

        $this->actingAs($this->manager)
            ->patch(route('incidents.status', [$this->project, $incident]), ['status' => 'resolved', 'resolution' => ''])
            ->assertSessionHasErrors('resolution');
        expect($incident->fresh()->status->value)->toBe('open');

        $this->actingAs($this->manager)
            ->patch(route('incidents.status', [$this->project, $incident]), ['status' => 'resolved', 'resolution' => 'Se aumentó el pool de conexiones.'])
            ->assertSessionHas('status');

        $fresh = $incident->fresh();
        expect($fresh->status->value)->toBe('resolved')
            ->and($fresh->resolution)->toBe('Se aumentó el pool de conexiones.')
            ->and($fresh->resolved_on->toDateString())->toBe(now()->toDateString());
    });

    it('pasa a "En resolución" sin resolución', function (): void {
        $incident = createIncidentFor($this->project);

        $this->actingAs($this->manager)->patch(route('incidents.status', [$this->project, $incident]), ['status' => 'resolving'])->assertSessionHas('status');

        expect($incident->fresh()->status->value)->toBe('resolving');
    });

    it('al reabrir vuelve a "En resolución", borra la fecha y conserva el valor anterior en la auditoría', function (): void {
        $incident = createIncidentFor($this->project, ['status' => 'resolved', 'resolution' => 'Corregido.', 'resolved_on' => now()->subDay()->startOfDay()]);

        $this->actingAs($this->manager)->patch(route('incidents.status', [$this->project, $incident]), ['status' => 'resolving'])->assertSessionHas('status');

        $entry = AuditLog::query()->where('action', 'incident.status_changed')->firstOrFail();
        expect($incident->fresh()->status->value)->toBe('resolving')
            ->and($incident->fresh()->resolved_on)->toBeNull()
            ->and($entry->before['status'])->toBe('resolved')
            ->and($entry->before['resolved_on'])->toBe(now()->subDay()->toDateString())
            ->and($entry->after['status'])->toBe('resolving')
            ->and($entry->after['resolved_on'])->toBeNull();
    });

    it('rechaza un estado desconocido', function (): void {
        $incident = createIncidentFor($this->project);

        $this->actingAs($this->manager)->patch(route('incidents.status', [$this->project, $incident]), ['status' => 'closed'])->assertSessionHasErrors('status');
    });
});

it('elimina un incidente y audita el alta, el cambio y la baja (FR-021)', function (): void {
    $this->actingAs($this->manager)->post(route('incidents.store', $this->project), incidentPayload($this->member));
    $incident = incidentsOf($this->project)[0];
    $this->actingAs($this->manager)->put(route('incidents.update', [$this->project, $incident]), incidentPayload($this->member, ['title' => 'Otro título']));
    $this->actingAs($this->manager)->delete(route('incidents.destroy', [$this->project, $incident]))->assertSessionHas('status');

    $updated = AuditLog::query()->where('action', 'incident.updated')->firstOrFail();

    expect(incidentsOf($this->project))->toBeEmpty()
        ->and(AuditLog::query()->where('action', 'incident.created')->exists())->toBeTrue()
        ->and($updated->before['title'])->toBe('La API de horarios falla')
        ->and($updated->after['title'])->toBe('Otro título')
        ->and(AuditLog::query()->where('action', 'incident.deleted')->exists())->toBeTrue();
});

describe('filtros', function (): void {
    it('filtra por estado, por prioridad y por ambos', function (): void {
        createIncidentFor($this->project, ['title' => 'Alta abierta', 'priority' => 'high', 'status' => 'open']);
        createIncidentFor($this->project, ['title' => 'Alta resuelta', 'priority' => 'high', 'status' => 'resolved', 'resolution' => 'ok', 'resolved_on' => now()->startOfDay()]);
        createIncidentFor($this->project, ['title' => 'Baja abierta', 'priority' => 'low', 'status' => 'open']);

        $page = fn (array $query) => $this->actingAs($this->manager)->get(route('incidents.index', [$this->project, ...$query]));

        $page([])->assertSee('Alta abierta')->assertSee('Alta resuelta')->assertSee('Baja abierta');
        $page(['estado' => 'open'])->assertSee('Alta abierta')->assertSee('Baja abierta')->assertDontSee('Alta resuelta');
        $page(['prioridad' => 'high'])->assertSee('Alta abierta')->assertSee('Alta resuelta')->assertDontSee('Baja abierta');
        $page(['estado' => 'open', 'prioridad' => 'high'])->assertSee('Alta abierta')->assertDontSee('Alta resuelta')->assertDontSee('Baja abierta');
    });

    it('muestra la prioridad y el estado con texto', function (): void {
        createIncidentFor($this->project, ['priority' => 'critical', 'status' => 'resolving']);

        $this->actingAs($this->manager)->get(route('incidents.index', $this->project))->assertSee('Crítica')->assertSee('En resolución');
    });

    it('abre el diálogo de edición con ?incidente= y el Superadmin solo lee', function (): void {
        $incident = createIncidentFor($this->project);

        $this->actingAs($this->manager)->get(route('incidents.index', [$this->project, 'incidente' => (string) $incident->getKey()]))
            ->assertOk()->assertSee(route('incidents.update', [$this->project, $incident]), false);

        $this->actingAs(User::factory()->superadmin()->create())->get(route('incidents.index', $this->project))
            ->assertOk()->assertDontSee(route('incidents.none', $this->project), false);
    });
});

describe('Sin incidentes por ahora', function (): void {
    it('se acepta sin incidentes y deja la declaración', function (): void {
        $this->actingAs($this->manager)->post(route('incidents.none', $this->project))->assertSessionHas('status');

        expect(IncidentDeclaration::query()->where('project_id', (string) $this->project->getKey())->count())->toBe(1)
            ->and(executionStatuses($this->project)['issue_log'])->toBe('completed');
    });

    it('se rechaza con incidentes sin resolver e indica cuántos', function (): void {
        createIncidentFor($this->project);
        createIncidentFor($this->project, ['status' => 'resolving']);
        createIncidentFor($this->project, ['status' => 'resolved', 'resolution' => 'ok', 'resolved_on' => now()->startOfDay()]);

        $this->actingAs($this->manager)->post(route('incidents.none', $this->project))
            ->assertSessionHas('error', 'Hay 2 incidentes sin resolver: resuélvelos antes de declarar que no hay incidentes.');

        expect(IncidentDeclaration::query()->count())->toBe(0);
    });

    it('se acepta con todos resueltos y no se duplica al repetirla', function (): void {
        createIncidentFor($this->project, ['status' => 'resolved', 'resolution' => 'ok', 'resolved_on' => now()->startOfDay()]);

        $this->actingAs($this->manager)->post(route('incidents.none', $this->project))->assertSessionHas('status');
        $this->actingAs($this->manager)->post(route('incidents.none', $this->project))->assertSessionHas('status');

        expect(IncidentDeclaration::query()->count())->toBe(1);
    });

    it('la elimina un incidente nuevo y deja el entregable pendiente', function (): void {
        $this->actingAs($this->manager)->post(route('incidents.none', $this->project));
        expect(executionStatuses($this->project)['issue_log'])->toBe('completed');

        $this->actingAs($this->manager)->post(route('incidents.store', $this->project), incidentPayload($this->member));

        expect(IncidentDeclaration::query()->count())->toBe(0)
            ->and(executionStatuses($this->project)['issue_log'])->toBe('pending');
    });
});

it('rechaza eliminar una tarea con incidentes asociados', function (): void {
    $task = createTaskFor($this->project);
    createIncidentFor($this->project, ['task_id' => (string) $task->getKey()]);

    $this->actingAs($this->manager)->delete(route('tasks.destroy', [$this->project, $task]))->assertSessionHas('error');

    expect($task->fresh())->not->toBeNull();
});

it('respeta el tope de incidentes por proyecto (config execution.limits.incidents)', function (): void {
    config(['execution.limits.incidents' => 1]);
    createIncidentFor($this->project);

    $this->actingAs($this->manager)->post(route('incidents.store', $this->project), incidentPayload($this->member))->assertSessionHas('error');

    expect(incidentsOf($this->project))->toHaveCount(1);
});

describe('permisos', function (): void {
    it('responde 403 al Superadmin y a un gerente ajeno en las escrituras', function (): void {
        $incident = createIncidentFor($this->project);

        foreach ([User::factory()->superadmin()->create(), User::factory()->manager()->create()] as $user) {
            $this->actingAs($user)->post(route('incidents.store', $this->project), incidentPayload($this->member))->assertForbidden();
            $this->actingAs($user)->put(route('incidents.update', [$this->project, $incident]), incidentPayload($this->member))->assertForbidden();
            $this->actingAs($user)->patch(route('incidents.status', [$this->project, $incident]), ['status' => 'resolving'])->assertForbidden();
            $this->actingAs($user)->delete(route('incidents.destroy', [$this->project, $incident]))->assertForbidden();
            $this->actingAs($user)->post(route('incidents.none', $this->project))->assertForbidden();
        }

        expect($incident->fresh()->status->value)->toBe('open');
    });

    it('responde 403 con el proyecto no Activo o fuera de Ejecución y Seguimiento', function (): void {
        foreach ([[ProjectStatus::Paused, Phase::Execution], [ProjectStatus::Active, Phase::Planning]] as [$status, $phase]) {
            $project = executionProject($this->manager, [], $status, $phase);

            $this->actingAs($this->manager)->post(route('incidents.store', $project), incidentPayload($this->member))->assertForbidden();
            $this->actingAs($this->manager)->post(route('incidents.none', $project))->assertForbidden();
        }
    });

    it('responde 404 si el incidente es de otro proyecto', function (): void {
        $foreign = createIncidentFor(executionProject($this->manager));

        $this->actingAs($this->manager)->put(route('incidents.update', [$this->project, $foreign]), incidentPayload($this->member))->assertNotFound();
        $this->actingAs($this->manager)->patch(route('incidents.status', [$this->project, $foreign]), ['status' => 'resolving'])->assertNotFound();
        $this->actingAs($this->manager)->delete(route('incidents.destroy', [$this->project, $foreign]))->assertNotFound();
    });
});
