<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec007Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = executionProject($this->manager);
    $this->plan = executionPlanFor($this->project);
    $this->member = createMemberFor($this->project, ['name' => 'Ana Paredes']);
    $this->build = $this->plan->activities[0];
    $this->milestone = $this->plan->activities[2];
    $this->story = $this->plan->scope_items[1];
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function taskPayload(TeamMember $member, array $overrides = []): array
{
    return array_merge([
        'name' => 'Construir la API',
        'description' => 'Servicios REST de tutorías.',
        'assignee_id' => (string) $member->getKey(),
        'planned_start' => now()->addDay()->toDateString(),
        'planned_end' => now()->addDays(6)->toDateString(),
        'activity_id' => '',
        'backlog_item_id' => '',
    ], $overrides);
}

function tasksOf(Project $project): array
{
    return Task::query()->where('project_id', (string) $project->getKey())->get()->all();
}

it('crea una tarea "Por hacer" con avance 0 y el responsable copiado (FR-001, Task.assignee)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('tasks.store', $this->project), taskPayload($this->member))
        ->assertRedirect(route('tasks.index', $this->project))
        ->assertSessionHas('status');

    $task = tasksOf($this->project)[0];
    expect($task->name)->toBe('Construir la API')
        ->and($task->status->value)->toBe('todo')
        ->and($task->progress)->toBe(0)
        ->and($task->assignee)->toBe(['type' => 'team_member', 'id' => (string) $this->member->getKey(), 'name' => 'Ana Paredes'])
        ->and($task->activity_id)->toBeNull()
        ->and($task->backlog_item_id)->toBeNull()
        ->and($task->created_by)->toBe((string) $this->manager->getKey());
});

it('propone el nombre y las fechas de la actividad al crear desde ella (FR-006)', function (): void {
    $response = $this->actingAs($this->manager)
        ->get(route('tasks.index', [$this->project, 'crear' => 'actividad:'.$this->build['id']]))
        ->assertOk();

    $response->assertSee('value="Construcción"', false)
        ->assertSee('value="'.$this->build['start']->toDateString().'"', false)
        ->assertSee('value="'.$this->build['end']->toDateString().'"', false);

    $this->actingAs($this->manager)
        ->post(route('tasks.store', $this->project), taskPayload($this->member, ['name' => 'Construcción', 'activity_id' => $this->build['id']]))
        ->assertRedirect(route('tasks.index', $this->project));

    expect(tasksOf($this->project)[0]->activity_id)->toBe($this->build['id']);
});

it('muestra cada error de validación junto al campo (Task.name, Task.description, Task.planned_end, Task.assignee)', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->from(route('tasks.index', $this->project))
        ->post(route('tasks.store', $this->project), taskPayload($this->member, $overrides))
        ->assertRedirect(route('tasks.index', $this->project))
        ->assertSessionHasErrors($field);

    expect(tasksOf($this->project))->toBe([]);
})->with([
    'nombre vacío' => [['name' => ''], 'name'],
    'nombre de más de 120' => [['name' => str_repeat('a', 121)], 'name'],
    'descripción de más de 1000' => [['description' => str_repeat('a', 1001)], 'description'],
    'sin responsable' => [['assignee_id' => ''], 'assignee_id'],
    'responsable inexistente' => [['assignee_id' => 'no-existe'], 'assignee_id'],
    'fin anterior al inicio' => [['planned_start' => '2026-12-20', 'planned_end' => '2026-12-10'], 'planned_end'],
    'sin fecha de inicio' => [['planned_start' => ''], 'planned_start'],
]);

it('rechaza un responsable dado de baja y uno de otro proyecto (FR-005)', function (): void {
    $left = createMemberFor($this->project, ['name' => 'Eva Ruiz', 'left_on' => now()->subDay()->startOfDay()]);
    $foreign = createMemberFor(executionProject(User::factory()->manager()->create()));

    foreach ([$left, $foreign] as $member) {
        $this->actingAs($this->manager)
            ->from(route('tasks.index', $this->project))
            ->post(route('tasks.store', $this->project), taskPayload($member))
            ->assertSessionHasErrors('assignee_id');
    }

    expect(tasksOf($this->project))->toBe([]);
});

it('valida el vínculo con el plan: excluyente, existente y sin hitos (Task.activity_id, Task.backlog_item_id)', function (array $overrides, string $field): void {
    $overrides = array_map(fn ($value) => $value === '@build' ? $this->build['id'] : ($value === '@story' ? $this->story['id'] : ($value === '@milestone' ? $this->milestone['id'] : $value)), $overrides);

    $this->actingAs($this->manager)
        ->from(route('tasks.index', $this->project))
        ->post(route('tasks.store', $this->project), taskPayload($this->member, $overrides))
        ->assertSessionHasErrors($field);

    expect(tasksOf($this->project))->toBe([]);
})->with([
    'actividad y backlog a la vez' => [['activity_id' => '@build', 'backlog_item_id' => '@story'], 'activity_id'],
    'actividad inexistente' => [['activity_id' => 'no-existe'], 'activity_id'],
    'actividad que es un hito' => [['activity_id' => '@milestone'], 'activity_id'],
    'backlog inexistente' => [['backlog_item_id' => 'no-existe'], 'backlog_item_id'],
    'backlog que es un paquete de la EDT' => [['backlog_item_id' => '@build'], 'backlog_item_id'],
]);

it('vincula una tarea a un elemento de backlog', function (): void {
    $this->actingAs($this->manager)
        ->post(route('tasks.store', $this->project), taskPayload($this->member, ['backlog_item_id' => $this->story['id']]))
        ->assertRedirect(route('tasks.index', $this->project));

    expect(tasksOf($this->project)[0]->backlog_item_id)->toBe($this->story['id']);
});

it('mueve la tarea entre columnas con las reglas de avance y fechas (FR-002, FR-003, FR-004)', function (): void {
    $task = createTaskFor($this->project, ['assignee' => ['type' => 'team_member', 'id' => (string) $this->member->getKey(), 'name' => 'Ana Paredes']]);
    $move = fn (array $data) => $this->actingAs($this->manager)->patch(route('tasks.move', [$this->project, $task]), $data);

    $move(['status' => 'in_progress', 'progress' => 30])->assertRedirect(route('tasks.index', $this->project));
    expect($task->fresh()->status->value)->toBe('in_progress')
        ->and($task->fresh()->progress)->toBe(30)
        ->and($task->fresh()->actual_start->toDateString())->toBe(now()->toDateString())
        ->and($task->fresh()->actual_end)->toBeNull();

    $move(['status' => 'done'])->assertRedirect(route('tasks.index', $this->project));
    expect($task->fresh()->progress)->toBe(100)
        ->and($task->fresh()->actual_end->toDateString())->toBe(now()->toDateString());

    $move(['status' => 'todo'])->assertRedirect(route('tasks.index', $this->project));
    expect($task->fresh()->progress)->toBe(0)
        ->and($task->fresh()->actual_start)->toBeNull()
        ->and($task->fresh()->actual_end)->toBeNull();

    $move(['status' => 'in_review', 'progress' => 100])->assertSessionHasErrors('progress');
    $move(['status' => 'nada'])->assertSessionHasErrors('status');
});

it('edita una tarea con su estado y avance y rechaza una combinación incoherente (Task.progress)', function (): void {
    $task = createTaskFor($this->project);

    $this->actingAs($this->manager)
        ->put(route('tasks.update', [$this->project, $task]), taskPayload($this->member, ['name' => 'Otro nombre', 'status' => 'in_progress', 'progress' => 55]))
        ->assertRedirect(route('tasks.index', $this->project));

    expect($task->fresh()->name)->toBe('Otro nombre')
        ->and($task->fresh()->progress)->toBe(55)
        ->and($task->fresh()->assignee['name'])->toBe('Ana Paredes');

    $this->actingAs($this->manager)
        ->from(route('tasks.index', $this->project))
        ->put(route('tasks.update', [$this->project, $task]), taskPayload($this->member, ['status' => 'todo', 'progress' => 20]))
        ->assertSessionHasErrors('progress');

    expect($task->fresh()->progress)->toBe(55);
});

it('elimina una tarea sin registros y rechaza la que tiene registros de trabajo (FR-007)', function (): void {
    $free = createTaskFor($this->project);
    $used = createTaskFor($this->project);
    createWorkLogFor($used);

    $this->actingAs($this->manager)->delete(route('tasks.destroy', [$this->project, $free]))
        ->assertRedirect(route('tasks.index', $this->project))->assertSessionHas('status');
    $this->actingAs($this->manager)->delete(route('tasks.destroy', [$this->project, $used]))
        ->assertSessionHas('error');

    expect($free->fresh())->toBeNull()
        ->and($used->fresh())->not->toBeNull();
});

it('audita cada alta, cambio, movimiento y eliminación con el valor anterior y el nuevo (FR-021)', function (): void {
    $this->actingAs($this->manager)->post(route('tasks.store', $this->project), taskPayload($this->member));
    $task = tasksOf($this->project)[0];

    $this->actingAs($this->manager)->put(route('tasks.update', [$this->project, $task]), taskPayload($this->member, ['name' => 'Renombrada', 'status' => 'todo', 'progress' => 0]));
    $this->actingAs($this->manager)->patch(route('tasks.move', [$this->project, $task]), ['status' => 'in_progress', 'progress' => 10]);
    $this->actingAs($this->manager)->delete(route('tasks.destroy', [$this->project, $task]));

    $updated = AuditLog::query()->where('action', 'task.updated')->firstOrFail();
    $moved = AuditLog::query()->where('action', 'task.moved')->firstOrFail();

    expect(AuditLog::query()->where('action', 'task.created')->exists())->toBeTrue()
        ->and($updated->before['name'])->toBe('Construir la API')
        ->and($updated->after['name'])->toBe('Renombrada')
        ->and($moved->before['status'])->toBe('todo')
        ->and($moved->after['status'])->toBe('in_progress')
        ->and($moved->after['progress'])->toBe(10)
        ->and(AuditLog::query()->where('action', 'task.deleted')->exists())->toBeTrue();
});

it('respeta el tope de tareas por proyecto (config execution.limits.tasks)', function (): void {
    config(['execution.limits.tasks' => 1]);
    createTaskFor($this->project);

    $this->actingAs($this->manager)
        ->post(route('tasks.store', $this->project), taskPayload($this->member))
        ->assertSessionHas('error');

    expect(tasksOf($this->project))->toHaveCount(1);
});

describe('permisos', function (): void {
    it('responde 403 al Superadmin y a un gerente ajeno en las escrituras', function (): void {
        $task = createTaskFor($this->project);
        $superadmin = User::factory()->superadmin()->create();
        $other = User::factory()->manager()->create();

        foreach ([$superadmin, $other] as $user) {
            $this->actingAs($user)->post(route('tasks.store', $this->project), taskPayload($this->member))->assertForbidden();
            $this->actingAs($user)->put(route('tasks.update', [$this->project, $task]), taskPayload($this->member))->assertForbidden();
            $this->actingAs($user)->patch(route('tasks.move', [$this->project, $task]), ['status' => 'done'])->assertForbidden();
            $this->actingAs($user)->delete(route('tasks.destroy', [$this->project, $task]))->assertForbidden();
        }

        $this->actingAs($other)->get(route('tasks.index', $this->project))->assertForbidden();
        expect($task->fresh()->status->value)->toBe('todo');
    });

    it('responde 403 con el proyecto no Activo o fuera de Ejecución y Seguimiento', function (): void {
        foreach ([[ProjectStatus::Paused, Phase::Execution], [ProjectStatus::Active, Phase::Planning], [ProjectStatus::Active, Phase::Closing]] as [$status, $phase]) {
            $project = executionProject($this->manager, [], $status, $phase);

            $this->actingAs($this->manager)->post(route('tasks.store', $project), taskPayload($this->member))->assertForbidden();
        }
    });

    it('responde 404 si la tarea es de otro proyecto', function (): void {
        $foreign = createTaskFor(executionProject($this->manager));

        $this->actingAs($this->manager)->put(route('tasks.update', [$this->project, $foreign]), taskPayload($this->member))->assertNotFound();
        $this->actingAs($this->manager)->patch(route('tasks.move', [$this->project, $foreign]), ['status' => 'done'])->assertNotFound();
        $this->actingAs($this->manager)->delete(route('tasks.destroy', [$this->project, $foreign]))->assertNotFound();
    });
});
