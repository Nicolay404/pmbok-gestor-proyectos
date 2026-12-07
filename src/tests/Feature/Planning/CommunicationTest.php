<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Communication;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = planningProject($this->manager);
    $this->member = TeamMember::factory()->forProject($this->project)->create(['name' => 'Ana Paredes']);
    $this->sponsor = createStakeholderFor($this->project, ['name' => 'María Torres', 'role' => 'Sponsor']);
    $this->client = createStakeholderFor($this->project, ['name' => 'Paola Ríos', 'role' => 'Usuaria líder']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function communicationPayload(object $test, array $overrides = []): array
{
    return array_merge([
        'information' => 'Avance semanal del proyecto y riesgos abiertos.',
        'stakeholder_ids' => [(string) $test->sponsor->getKey(), (string) $test->client->getKey()],
        'frequency' => 'weekly',
        'medium' => 'meeting',
        'owner' => 'team_member:'.$test->member->getKey(),
    ], $overrides);
}

function communicationsOf(Project $project): array
{
    return Communication::query()->where('project_id', (string) $project->getKey())->get()->all();
}

it('registra una comunicación con destinatarios, frecuencia, medio y responsable (FR-021)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('communications.store', $this->project), communicationPayload($this))
        ->assertRedirect(route('communications.index', $this->project))
        ->assertSessionHas('status');

    $communication = communicationsOf($this->project)[0];
    expect($communication->information)->toBe('Avance semanal del proyecto y riesgos abiertos.')
        ->and($communication->stakeholder_ids)->toBe([(string) $this->sponsor->getKey(), (string) $this->client->getKey()])
        ->and($communication->frequency->value)->toBe('weekly')
        ->and($communication->medium->value)->toBe('meeting')
        ->and($communication->owner)->toBe(['type' => 'team_member', 'id' => (string) $this->member->getKey(), 'name' => 'Ana Paredes'])
        ->and($communication->created_by)->toBe((string) $this->manager->getKey());
});

it('muestra cada error de validación junto al campo (Communication.information, Communication.stakeholder_ids...)', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->from(route('communications.index', $this->project))
        ->post(route('communications.store', $this->project), communicationPayload($this, $overrides))
        ->assertRedirect(route('communications.index', $this->project))
        ->assertSessionHasErrors($field);

    expect(communicationsOf($this->project))->toBe([]);
})->with([
    'información vacía' => [['information' => ''], 'information'],
    'información de más de 500' => [['information' => str_repeat('a', 501)], 'information'],
    'sin destinatarios' => [['stakeholder_ids' => []], 'stakeholder_ids'],
    'destinatarios ausentes' => [['stakeholder_ids' => null], 'stakeholder_ids'],
    'frecuencia desconocida' => [['frequency' => 'cada rato'], 'frequency'],
    'sin frecuencia' => [['frequency' => ''], 'frequency'],
    'medio desconocido' => [['medium' => 'paloma'], 'medium'],
    'sin responsable' => [['owner' => ''], 'owner'],
]);

it('rechaza destinatarios inactivos o de otro proyecto', function (): void {
    $inactive = createStakeholderFor($this->project, ['status' => 'inactive', 'deactivated_on' => now()->startOfDay(), 'deactivation_reason' => 'Salió']);
    $foreign = createStakeholderFor(planningProject($this->manager));

    foreach ([$inactive, $foreign] as $candidate) {
        $this->actingAs($this->manager)
            ->post(route('communications.store', $this->project), communicationPayload($this, ['stakeholder_ids' => [(string) $this->sponsor->getKey(), (string) $candidate->getKey()]]))
            ->assertSessionHasErrors('stakeholder_ids.1');
    }

    expect(communicationsOf($this->project))->toBe([]);
});

it('rechaza un responsable que no es miembro activo ni interesado activo del proyecto', function (): void {
    $left = TeamMember::factory()->forProject($this->project)->left()->create();

    $this->actingAs($this->manager)
        ->post(route('communications.store', $this->project), communicationPayload($this, ['owner' => 'team_member:'.$left->getKey()]))
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'responsable'));

    expect(communicationsOf($this->project))->toBe([]);
});

it('muestra los destinatarios como lista y marca a los que ya no están activos', function (): void {
    Communication::factory()->forProject($this->project)->create([
        'information' => 'Informe mensual de costos',
        'stakeholder_ids' => [(string) $this->sponsor->getKey(), (string) $this->client->getKey()],
        'frequency' => 'monthly',
        'medium' => 'report',
        'owner' => ['type' => 'team_member', 'id' => (string) $this->member->getKey(), 'name' => 'Ana Paredes'],
    ]);
    $this->client->update(['status' => 'inactive', 'deactivated_on' => now()->startOfDay(), 'deactivation_reason' => 'Salió']);

    $this->actingAs($this->manager)
        ->get(route('communications.index', $this->project))
        ->assertOk()
        ->assertSee('Informe mensual de costos')
        ->assertSee('María Torres')
        ->assertSee('Paola Ríos')
        ->assertSee('(inactivo)')
        ->assertSee('Mensual')
        ->assertSee('Informe')
        ->assertSee('Ana Paredes');
});

it('edita una comunicación conservando destinatarios que ya no están activos', function (): void {
    $this->actingAs($this->manager)->post(route('communications.store', $this->project), communicationPayload($this));
    $communication = communicationsOf($this->project)[0];
    $this->client->update(['status' => 'inactive', 'deactivated_on' => now()->startOfDay(), 'deactivation_reason' => 'Salió']);

    $this->actingAs($this->manager)
        ->put(route('communications.update', [$this->project, $communication]), communicationPayload($this, ['frequency' => 'biweekly']))
        ->assertRedirect(route('communications.index', $this->project));

    expect($communication->fresh()->frequency->value)->toBe('biweekly')
        ->and($communication->fresh()->stakeholder_ids)->toHaveCount(2);
});

it('completa communications_plan con una comunicación y lo reabre al borrar la última (FR-024)', function (): void {
    $this->actingAs($this->manager)->post(route('communications.store', $this->project), communicationPayload($this));
    expect(planningStatuses($this->project)['communications_plan'])->toBe('completed');

    $this->actingAs($this->manager)->delete(route('communications.destroy', [$this->project, communicationsOf($this->project)[0]]));
    expect(planningStatuses($this->project)['communications_plan'])->toBe('pending');
});

it('audita cada cambio con el valor anterior y el nuevo (FR-026)', function (): void {
    $this->actingAs($this->manager)->post(route('communications.store', $this->project), communicationPayload($this));
    $communication = communicationsOf($this->project)[0];
    $this->actingAs($this->manager)->put(route('communications.update', [$this->project, $communication]), communicationPayload($this, ['frequency' => 'daily']));
    $this->actingAs($this->manager)->delete(route('communications.destroy', [$this->project, $communication]));

    $created = AuditLog::query()->where('action', 'communication.created')->firstOrFail();
    $updated = AuditLog::query()->where('action', 'communication.updated')->firstOrFail();
    $deleted = AuditLog::query()->where('action', 'communication.deleted')->firstOrFail();

    expect($created->before)->toBeNull()
        ->and($created->after['frequency'])->toBe('weekly')
        ->and($updated->before['frequency'])->toBe('weekly')
        ->and($updated->after['frequency'])->toBe('daily')
        ->and($deleted->before['frequency'])->toBe('daily')
        ->and($deleted->after)->toBeNull();
});

it('se puede modificar con las líneas base congeladas y en cualquier fase (FR-023)', function (): void {
    $execution = Project::factory()->managedBy($this->manager)->inPhase(Phase::Execution)->create();
    $member = TeamMember::factory()->forProject($execution)->create();
    $stakeholder = createStakeholderFor($execution);
    createPlanFor($execution)->update(['status' => 'frozen', 'baseline_version' => 1]);

    $this->actingAs($this->manager)
        ->post(route('communications.store', $execution), communicationPayload($this, ['stakeholder_ids' => [(string) $stakeholder->getKey()], 'owner' => 'team_member:'.$member->getKey()]))
        ->assertRedirect(route('communications.index', $execution));

    expect(communicationsOf($execution))->toHaveCount(1);
});

it('abre el diálogo de edición de la comunicación elegida con sus datos', function (): void {
    $communication = Communication::factory()->forProject($this->project)->create(['information' => 'Informe de avance']);

    $this->actingAs($this->manager)
        ->get(route('communications.index', [$this->project, 'comunicacion' => (string) $communication->getKey()]))
        ->assertOk()
        ->assertSee('dlg-communication-edit', false)
        ->assertSee('Informe de avance');
});

it('explica el estado vacío y que primero se registran los interesados', function (): void {
    $empty = planningProject($this->manager);

    $this->actingAs($this->manager)
        ->get(route('communications.index', $empty))
        ->assertOk()
        ->assertSee('Todavía no hay comunicaciones')
        ->assertSee('Registra primero a los interesados');
});

describe('aislamiento de las rutas del plan de comunicaciones (SC-005)', function (): void {
    it('responde 403 a un gerente ajeno', function (): void {
        $other = User::factory()->manager()->create();

        $this->actingAs($other)->get(route('communications.index', $this->project))->assertForbidden();
        $this->actingAs($other)->post(route('communications.store', $this->project), communicationPayload($this))->assertForbidden();
    });

    it('responde 404 si la comunicación es de otro proyecto', function (): void {
        $foreign = Communication::factory()->forProject(planningProject($this->manager))->create();

        $this->actingAs($this->manager)->put(route('communications.update', [$this->project, $foreign]), communicationPayload($this))->assertNotFound();
        $this->actingAs($this->manager)->delete(route('communications.destroy', [$this->project, $foreign]))->assertNotFound();
        expect($foreign->fresh())->not->toBeNull();
    });

    it('deja al Superadmin ver el plan sin botones y le responde 403 al escribir', function (): void {
        $superadmin = User::factory()->superadmin()->create();
        Communication::factory()->forProject($this->project)->create(['information' => 'Informe visible']);

        $this->actingAs($superadmin)
            ->get(route('communications.index', $this->project))
            ->assertOk()
            ->assertSee('Informe visible')
            ->assertDontSee('data-open-dialog="dlg-communication-new', false);

        $this->actingAs($superadmin)->post(route('communications.store', $this->project), communicationPayload($this))->assertForbidden();
    });
});
