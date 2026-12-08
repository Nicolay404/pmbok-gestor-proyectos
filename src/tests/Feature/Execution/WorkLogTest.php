<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\WorkLog;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec007Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = executionProject($this->manager);
    $this->member = createMemberFor($this->project, ['name' => 'Ana Paredes']);
    $this->task = createTaskFor($this->project, ['name' => 'Construir la API']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function logPayload(TeamMember $member, array $overrides = []): array
{
    return array_merge([
        'worked_on' => now()->subDay()->toDateString(),
        'member_id' => (string) $member->getKey(),
        'hours' => '2',
        'amount' => '50,00',
        'note' => 'Servicios REST.',
    ], $overrides);
}

function logsOf(Project $project): array
{
    return WorkLog::query()->where('project_id', (string) $project->getKey())->orderBy('created_at')->get()->all();
}

it('crea un registro con el monto en centavos y el miembro copiado (FR-008)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('worklogs.store', [$this->project, $this->task]), logPayload($this->member))
        ->assertRedirect(route('worklogs.index', $this->project))
        ->assertSessionHas('status');

    $log = logsOf($this->project)[0];
    expect($log->hours)->toBe(2.0)
        ->and($log->amount_cents)->toBe(5000)
        ->and($log->task_id)->toBe((string) $this->task->getKey())
        ->and($log->member)->toBe(['id' => (string) $this->member->getKey(), 'name' => 'Ana Paredes'])
        ->and($log->note)->toBe('Servicios REST.');
});

it('crear, corregir y eliminar recalculan horas y costo con suma exacta (FR-009)', function (): void {
    $this->actingAs($this->manager)->post(route('worklogs.store', [$this->project, $this->task]), logPayload($this->member, ['hours' => '1,25', 'amount' => '10,10']));
    $this->actingAs($this->manager)->post(route('worklogs.store', [$this->project, $this->task]), logPayload($this->member, ['hours' => '0,75', 'amount' => '20,20']));

    $totals = fn (): array => [
        array_sum(array_map(fn (WorkLog $log): float => $log->hours, logsOf($this->project))),
        array_sum(array_map(fn (WorkLog $log): int => $log->amount_cents, logsOf($this->project))),
    ];

    expect($totals())->toBe([2.0, 3030]);

    $first = logsOf($this->project)[0];
    $this->actingAs($this->manager)->put(route('worklogs.update', [$this->project, $first]), logPayload($this->member, ['hours' => '2', 'amount' => '0,10']));
    expect($totals())->toBe([2.75, 2030]);

    $this->actingAs($this->manager)->delete(route('worklogs.destroy', [$this->project, $first]))->assertSessionHas('status');
    expect($totals())->toBe([0.75, 2020]);
});

it('rechaza un registro sin horas ni monto, o con valores negativos o fuera de rango', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->post(route('worklogs.store', [$this->project, $this->task]), logPayload($this->member, $overrides))
        ->assertSessionHasErrors($field);

    expect(logsOf($this->project))->toBeEmpty();
})->with([
    'sin horas ni monto' => [['hours' => '0', 'amount' => '0'], 'hours'],
    'horas vacías y monto vacío' => [['hours' => '', 'amount' => ''], 'hours'],
    'horas negativas' => [['hours' => '-1'], 'hours'],
    'monto negativo' => [['amount' => '-5'], 'amount'],
    'más de 24 horas' => [['hours' => '24,25'], 'hours'],
    'no múltiplo de 0,25' => [['hours' => '1,1'], 'hours'],
    'monto con tres decimales' => [['amount' => '1,234'], 'amount'],
]);

it('acepta un registro solo de costo y uno de horas con monto 0', function (): void {
    $this->actingAs($this->manager)->post(route('worklogs.store', [$this->project, $this->task]), logPayload($this->member, ['hours' => '0', 'amount' => '120,50']))->assertSessionHasNoErrors();
    $this->actingAs($this->manager)->post(route('worklogs.store', [$this->project, $this->task]), logPayload($this->member, ['hours' => '24', 'amount' => '0']))->assertSessionHasNoErrors();

    expect(array_map(fn (WorkLog $log): int => $log->amount_cents, logsOf($this->project)))->toBe([12050, 0]);
});

it('rechaza una fecha de trabajo futura y acepta hoy', function (): void {
    $this->actingAs($this->manager)
        ->post(route('worklogs.store', [$this->project, $this->task]), logPayload($this->member, ['worked_on' => now()->addDay()->toDateString()]))
        ->assertSessionHasErrors('worked_on');

    $this->actingAs($this->manager)
        ->post(route('worklogs.store', [$this->project, $this->task]), logPayload($this->member, ['worked_on' => now()->toDateString()]))
        ->assertSessionHasNoErrors();
});

it('un miembro dado de baja solo vale para fechas anteriores a su baja', function (): void {
    $gone = createMemberFor($this->project, ['name' => 'Luis Vera', 'left_on' => now()->subDays(5)->startOfDay()]);

    $this->actingAs($this->manager)
        ->post(route('worklogs.store', [$this->project, $this->task]), logPayload($gone, ['worked_on' => now()->subDay()->toDateString()]))
        ->assertSessionHasErrors('member_id');

    $this->actingAs($this->manager)
        ->post(route('worklogs.store', [$this->project, $this->task]), logPayload($gone, ['worked_on' => now()->subDays(7)->toDateString()]))
        ->assertSessionHasNoErrors();
});

it('rechaza un miembro de otro proyecto', function (): void {
    $foreign = createMemberFor(executionProject($this->manager));

    $this->actingAs($this->manager)
        ->post(route('worklogs.store', [$this->project, $this->task]), logPayload($foreign))
        ->assertSessionHasErrors('member_id');
});

it('audita cada alta, corrección y eliminación con el valor anterior y el nuevo (FR-021)', function (): void {
    $this->actingAs($this->manager)->post(route('worklogs.store', [$this->project, $this->task]), logPayload($this->member));
    $log = logsOf($this->project)[0];
    $this->actingAs($this->manager)->put(route('worklogs.update', [$this->project, $log]), logPayload($this->member, ['hours' => '3', 'amount' => '75']));
    $this->actingAs($this->manager)->delete(route('worklogs.destroy', [$this->project, $log]));

    $updated = AuditLog::query()->where('action', 'worklog.updated')->firstOrFail();

    expect(AuditLog::query()->where('action', 'worklog.created')->exists())->toBeTrue()
        ->and($updated->before['hours'])->toBe(2.0)
        ->and($updated->before['amount_cents'])->toBe(5000)
        ->and($updated->after['hours'])->toBe(3.0)
        ->and($updated->after['amount_cents'])->toBe(7500)
        ->and(AuditLog::query()->where('action', 'worklog.deleted')->exists())->toBeTrue();
});

it('respeta el tope de registros por proyecto (config execution.limits.work_logs)', function (): void {
    config(['execution.limits.work_logs' => 1]);
    createWorkLogFor($this->task);

    $this->actingAs($this->manager)
        ->post(route('worklogs.store', [$this->project, $this->task]), logPayload($this->member))
        ->assertSessionHas('error');

    expect(logsOf($this->project))->toHaveCount(1);
});

it('completa el entregable de registros con el primero y lo reabre al eliminar el último', function (): void {
    $this->actingAs($this->manager)->post(route('worklogs.store', [$this->project, $this->task]), logPayload($this->member));
    $status = fn (): string => collect($this->project->fresh()->deliverables)->firstWhere('key', 'actuals_log')['status'];

    expect($status())->toBe('completed');

    $this->actingAs($this->manager)->delete(route('worklogs.destroy', [$this->project, logsOf($this->project)[0]]));
    expect($status())->toBe('pending');
});

describe('página de registros', function (): void {
    it('lista los registros con su tarea, filtra por tarea y muestra los totales con 2 decimales', function (): void {
        $other = createTaskFor($this->project, ['name' => 'Escribir pruebas']);
        createWorkLogFor($this->task, ['hours' => 2.0, 'amount_cents' => 12345]);
        createWorkLogFor($other, ['hours' => 1.5, 'amount_cents' => 1000]);

        $this->actingAs($this->manager)->get(route('worklogs.index', $this->project))
            ->assertOk()->assertSee('Construir la API')->assertSee('Escribir pruebas')
            ->assertSee('US$ 133,45')->assertSee('3,5');

        $this->actingAs($this->manager)->get(route('worklogs.index', [$this->project, 'tarea' => (string) $other->getKey()]))
            ->assertOk()->assertSee('US$ 10,00')->assertDontSee('US$ 123,45');
    });

    it('abre el diálogo de edición con ?registro= y el Superadmin solo lee', function (): void {
        $log = createWorkLogFor($this->task);

        $this->actingAs($this->manager)->get(route('worklogs.index', [$this->project, 'registro' => (string) $log->getKey()]))
            ->assertOk()->assertSee(route('worklogs.update', [$this->project, $log]), false);

        $this->actingAs(User::factory()->superadmin()->create())->get(route('worklogs.index', $this->project))
            ->assertOk()->assertDontSee(route('worklogs.store', [$this->project, $this->task]), false);
    });
});

describe('permisos', function (): void {
    it('responde 403 al Superadmin y a un gerente ajeno en las escrituras', function (): void {
        $log = createWorkLogFor($this->task);

        foreach ([User::factory()->superadmin()->create(), User::factory()->manager()->create()] as $user) {
            $this->actingAs($user)->post(route('worklogs.store', [$this->project, $this->task]), logPayload($this->member))->assertForbidden();
            $this->actingAs($user)->put(route('worklogs.update', [$this->project, $log]), logPayload($this->member))->assertForbidden();
            $this->actingAs($user)->delete(route('worklogs.destroy', [$this->project, $log]))->assertForbidden();
        }

        expect(logsOf($this->project))->toHaveCount(1);
    });

    it('responde 403 con el proyecto no Activo o fuera de Ejecución y Seguimiento', function (): void {
        foreach ([[ProjectStatus::Paused, Phase::Execution], [ProjectStatus::Active, Phase::Planning]] as [$status, $phase]) {
            $project = executionProject($this->manager, [], $status, $phase);
            $task = createTaskFor($project);

            $this->actingAs($this->manager)->post(route('worklogs.store', [$project, $task]), logPayload($this->member))->assertForbidden();
        }
    });

    it('responde 404 si la tarea o el registro son de otro proyecto', function (): void {
        $other = executionProject($this->manager);
        $foreignTask = createTaskFor($other);
        $foreignLog = createWorkLogFor($foreignTask);

        $this->actingAs($this->manager)->post(route('worklogs.store', [$this->project, $foreignTask]), logPayload($this->member))->assertNotFound();
        $this->actingAs($this->manager)->put(route('worklogs.update', [$this->project, $foreignLog]), logPayload($this->member))->assertNotFound();
        $this->actingAs($this->manager)->delete(route('worklogs.destroy', [$this->project, $foreignLog]))->assertNotFound();
    });
});
