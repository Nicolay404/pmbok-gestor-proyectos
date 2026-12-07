<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\ProjectCharter;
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
 * @return array<string, string>
 */
function deactivationPayload(array $overrides = []): array
{
    return array_merge(['deactivated_on' => now()->toDateString(), 'deactivation_reason' => 'Dejó la empresa'], $overrides);
}

it('desactiva con fecha y motivo y reactiva después (FR-003)', function (): void {
    $stakeholder = createStakeholderFor($this->project);
    createStakeholderFor($this->project);

    $this->actingAs($this->manager)
        ->patch(route('stakeholders.deactivate', [$this->project, $stakeholder]), deactivationPayload())
        ->assertRedirect(route('stakeholders.index', $this->project));

    $fresh = $stakeholder->fresh();
    expect($fresh->isActive())->toBeFalse()
        ->and($fresh->deactivated_on->toDateString())->toBe(now()->toDateString())
        ->and($fresh->deactivation_reason)->toBe('Dejó la empresa')
        ->and(AuditLog::query()->where('action', 'stakeholder.deactivated')->exists())->toBeTrue();

    $this->actingAs($this->manager)
        ->patch(route('stakeholders.reactivate', [$this->project, $stakeholder]))
        ->assertRedirect(route('stakeholders.index', $this->project));

    $fresh = $stakeholder->fresh();
    expect($fresh->isActive())->toBeTrue()
        ->and($fresh->deactivated_on)->toBeNull()
        ->and($fresh->deactivation_reason)->toBeNull()
        ->and(AuditLog::query()->where('action', 'stakeholder.reactivated')->exists())->toBeTrue();
});

it('exige fecha no futura y motivo para desactivar', function (array $overrides, string $field): void {
    $stakeholder = createStakeholderFor($this->project);

    $this->actingAs($this->manager)
        ->patch(route('stakeholders.deactivate', [$this->project, $stakeholder]), deactivationPayload($overrides))
        ->assertSessionHasErrors($field);

    expect($stakeholder->fresh()->isActive())->toBeTrue();
})->with([
    'fecha futura' => [['deactivated_on' => now()->addDay()->toDateString()], 'deactivated_on'],
    'sin fecha' => [['deactivated_on' => ''], 'deactivated_on'],
    'sin motivo' => [['deactivation_reason' => ''], 'deactivation_reason'],
]);

it('elimina un interesado que nunca se usó (FR-003a)', function (): void {
    $stakeholder = createStakeholderFor($this->project);

    $this->actingAs($this->manager)
        ->delete(route('stakeholders.destroy', [$this->project, $stakeholder]))
        ->assertRedirect(route('stakeholders.index', $this->project));

    expect($stakeholder->fresh())->toBeNull()
        ->and(AuditLog::query()->where('action', 'stakeholder.deleted')->exists())->toBeTrue();
});

it('rechaza eliminar un interesado ya usado (FR-003a)', function (): void {
    $stakeholder = createStakeholderFor($this->project, ['used' => true]);

    $this->actingAs($this->manager)
        ->delete(route('stakeholders.destroy', [$this->project, $stakeholder]))
        ->assertRedirect()
        ->assertSessionHas('error', 'Este interesado ya participó en el proyecto; desactívalo en lugar de eliminarlo.');

    expect($stakeholder->fresh())->not->toBeNull();
});

it('no deja desactivar al sponsor del acta en Inicio (FR-003b)', function (): void {
    $sponsor = createStakeholderFor($this->project);
    ProjectCharter::factory()->forProject($this->project)->create(['sponsor_id' => (string) $sponsor->getKey()]);

    $this->actingAs($this->manager)
        ->patch(route('stakeholders.deactivate', [$this->project, $sponsor]), deactivationPayload())
        ->assertRedirect()
        ->assertSessionHas('error', 'Designa otro sponsor en el acta antes de desactivarlo.');

    expect($sponsor->fresh()->isActive())->toBeTrue();
});

it('deja desactivar al sponsor fuera de Inicio (FR-003b)', function (): void {
    $project = initiationProject($this->manager, phase: Phase::Planning);
    $sponsor = createStakeholderFor($project);
    approvedCharterFor($project, $sponsor);

    $this->actingAs($this->manager)
        ->patch(route('stakeholders.deactivate', [$project, $sponsor]), deactivationPayload())
        ->assertRedirect(route('stakeholders.index', $project));

    expect($sponsor->fresh()->isActive())->toBeFalse();
});

it('reabre el registro al desactivar al último interesado activo en Inicio (FR-006)', function (): void {
    $this->actingAs($this->manager)->post(route('stakeholders.store', $this->project), [
        'name' => 'Único', 'role' => 'Usuario', 'power' => 2, 'interest' => 2, 'engagement_strategy' => 'Informar.',
    ]);
    expect(initiationStatuses($this->project)['stakeholder_register'])->toBe('completed');

    $stakeholder = Stakeholder::query()->where('project_id', $this->project->getKey())->firstOrFail();
    $this->actingAs($this->manager)
        ->patch(route('stakeholders.deactivate', [$this->project, $stakeholder]), deactivationPayload());

    expect(initiationStatuses($this->project)['stakeholder_register'])->toBe('pending');
});
