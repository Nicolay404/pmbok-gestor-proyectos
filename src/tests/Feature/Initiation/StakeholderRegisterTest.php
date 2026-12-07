<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Stakeholder;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = initiationProject($this->manager);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function stakeholderPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'María Torres',
        'role' => 'Sponsor',
        'organization' => 'Dirección General',
        'email' => 'maria.torres@example.com',
        'power' => 5,
        'interest' => 4,
        'engagement_strategy' => 'Reunión quincenal de seguimiento.',
    ], $overrides);
}

it('registra un interesado con todos sus datos y completa el registro en Inicio (FR-001, FR-006)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('stakeholders.store', $this->project), stakeholderPayload())
        ->assertRedirect(route('stakeholders.index', $this->project))
        ->assertSessionHas('status');

    $stakeholder = Stakeholder::query()->where('project_id', $this->project->getKey())->firstOrFail();
    expect($stakeholder->name)->toBe('María Torres')
        ->and($stakeholder->power)->toBe(5)
        ->and($stakeholder->interest)->toBe(4)
        ->and($stakeholder->isActive())->toBeTrue()
        ->and($stakeholder->used)->toBeFalse()
        ->and($stakeholder->created_by)->toBe((string) $this->manager->getKey())
        ->and(initiationStatuses($this->project)['stakeholder_register'])->toBe('completed');

    $entry = AuditLog::query()->where('action', 'stakeholder.created')->firstOrFail();
    expect($entry->before)->toBeNull()
        ->and($entry->after['name'])->toBe('María Torres');
});

it('muestra cada error de validación junto a su campo (FR-001, FR-002)', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->from(route('stakeholders.index', $this->project))
        ->post(route('stakeholders.store', $this->project), stakeholderPayload($overrides))
        ->assertRedirect(route('stakeholders.index', $this->project))
        ->assertSessionHasErrors($field);

    expect(Stakeholder::query()->count())->toBe(0);
})->with([
    'nombre vacío' => [['name' => ''], 'name'],
    'nombre de más de 120' => [['name' => str_repeat('a', 121)], 'name'],
    'poder 0' => [['power' => 0], 'power'],
    'poder 6' => [['power' => 6], 'power'],
    'interés no entero' => [['interest' => 'alto'], 'interest'],
    'interés 0' => [['interest' => 0], 'interest'],
    'correo inválido' => [['email' => 'no-es-correo'], 'email'],
    'rol vacío' => [['role' => ''], 'role'],
    'sin estrategia' => [['engagement_strategy' => ''], 'engagement_strategy'],
]);

it('edita un interesado y audita el valor anterior y el nuevo (FR-003, FR-020)', function (): void {
    $stakeholder = createStakeholderFor($this->project, ['name' => 'Luis Paz', 'power' => 2]);

    $this->actingAs($this->manager)
        ->put(route('stakeholders.update', [$this->project, $stakeholder]), stakeholderPayload(['name' => 'Luis Paz', 'power' => 4]))
        ->assertRedirect(route('stakeholders.index', $this->project));

    expect($stakeholder->fresh()->power)->toBe(4);

    $entry = AuditLog::query()->where('action', 'stakeholder.updated')->firstOrFail();
    expect($entry->before['power'])->toBe(2)
        ->and($entry->after['power'])->toBe(4);
});

it('permite registrar interesados en Planificación sin tocar los entregables de Inicio (FR-004)', function (): void {
    $project = initiationProject($this->manager, phase: Phase::Planning);

    $this->actingAs($this->manager)
        ->post(route('stakeholders.store', $project), stakeholderPayload())
        ->assertRedirect(route('stakeholders.index', $project));

    expect(Stakeholder::query()->where('project_id', $project->getKey())->count())->toBe(1)
        ->and(initiationStatuses($project)['stakeholder_register'])->toBe('pending');
});

it('rechaza el registro con el proyecto En pausa (FR-004)', function (): void {
    $project = initiationProject($this->manager, projectStatus: ProjectStatus::Paused);

    $this->actingAs($this->manager)
        ->post(route('stakeholders.store', $project), stakeholderPayload())
        ->assertForbidden();

    expect(Stakeholder::query()->count())->toBe(0);
});

it('muestra el registro con su tabla y el estado vacío', function (): void {
    $this->actingAs($this->manager)
        ->get(route('stakeholders.index', $this->project))
        ->assertOk()
        ->assertSee('Todavía no hay interesados')
        ->assertSee('Registrar interesado');

    createStakeholderFor($this->project, ['name' => 'Ana Ruiz', 'power' => 5, 'interest' => 5]);
    createStakeholderFor($this->project, ['name' => 'Pedro Gil', 'status' => 'inactive', 'deactivated_on' => now()->startOfDay(), 'deactivation_reason' => 'Cambio de área']);

    $this->actingAs($this->manager)
        ->get(route('stakeholders.index', $this->project))
        ->assertOk()
        ->assertSee('Ana Ruiz')
        ->assertSee('Gestionar de cerca')
        ->assertDontSee('Pedro Gil');

    $this->actingAs($this->manager)
        ->get(route('stakeholders.index', [$this->project, 'inactivos' => 1]))
        ->assertOk()
        ->assertSee('Pedro Gil')
        ->assertSee('Inactivo');
});

describe('aislamiento de las rutas de interesados (SC-002)', function (): void {
    it('responde 403 a un gerente ajeno', function (): void {
        $other = User::factory()->manager()->create();
        $stakeholder = createStakeholderFor($this->project);

        $this->actingAs($other)->get(route('stakeholders.index', $this->project))->assertForbidden();
        $this->actingAs($other)->post(route('stakeholders.store', $this->project), stakeholderPayload())->assertForbidden();
        $this->actingAs($other)->put(route('stakeholders.update', [$this->project, $stakeholder]), stakeholderPayload())->assertForbidden();
        $this->actingAs($other)->delete(route('stakeholders.destroy', [$this->project, $stakeholder]))->assertForbidden();
    });

    it('responde 404 si el interesado es de otro proyecto', function (): void {
        $otherProject = initiationProject($this->manager);
        $foreign = createStakeholderFor($otherProject);

        $this->actingAs($this->manager)
            ->put(route('stakeholders.update', [$this->project, $foreign]), stakeholderPayload())
            ->assertNotFound();
        $this->actingAs($this->manager)
            ->delete(route('stakeholders.destroy', [$this->project, $foreign]))
            ->assertNotFound();

        expect($foreign->fresh())->not->toBeNull();
    });

    it('deja al Superadmin ver el registro sin botones de edición y le responde 403 al escribir (FR-019)', function (): void {
        $superadmin = User::factory()->superadmin()->create();
        $stakeholder = createStakeholderFor($this->project, ['name' => 'Ana Ruiz']);

        $this->actingAs($superadmin)
            ->get(route('stakeholders.index', $this->project))
            ->assertOk()
            ->assertSee('Ana Ruiz')
            ->assertDontSee('Registrar interesado')
            ->assertDontSee('data-open-dialog="dlg-stakeholder-edit-', false);

        $this->actingAs($superadmin)->post(route('stakeholders.store', $this->project), stakeholderPayload())->assertForbidden();
        $this->actingAs($superadmin)
            ->patch(route('stakeholders.deactivate', [$this->project, $stakeholder]), ['deactivated_on' => now()->toDateString(), 'deactivation_reason' => 'x'])
            ->assertForbidden();
    });
});
