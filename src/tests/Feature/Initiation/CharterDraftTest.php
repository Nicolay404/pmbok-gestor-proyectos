<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\ProjectCharter;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = initiationProject($this->manager);
    $this->sponsor = createStakeholderFor($this->project, ['name' => 'María Torres', 'role' => 'Sponsor']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function charterPayload(array $overrides = []): array
{
    return array_merge([
        'version' => 0,
        'objective' => 'Digitalizar la gestión de proyectos de la PMO.',
        'business_justification' => 'Reduce el tiempo de reporte en un 40 %.',
        'high_level_scope' => 'Portafolio, fases y cuadros de mando.',
        'preliminary_budget' => '12500,50',
        'preliminary_start' => '2027-01-04',
        'preliminary_end' => '2027-06-30',
        'sponsor_id' => '',
        'assumptions' => "El equipo está disponible.\nLa PMO valida cada fase.",
        'constraints' => 'Presupuesto cerrado.',
    ], $overrides);
}

it('crea el acta en borrador con campos parciales (FR-008)', function (): void {
    $this->actingAs($this->manager)
        ->put(route('charter.update', $this->project), ['version' => 0, 'objective' => 'Solo el objetivo por ahora.'])
        ->assertRedirect(route('charter.show', $this->project))
        ->assertSessionHas('status');

    $charter = ProjectCharter::query()->where('project_id', $this->project->getKey())->firstOrFail();
    expect($charter->isApproved())->toBeFalse()
        ->and($charter->objective)->toBe('Solo el objetivo por ahora.')
        ->and($charter->version)->toBe(1)
        ->and($charter->assumptions)->toBe([])
        ->and($charter->created_by)->toBe((string) $this->manager->getKey())
        ->and($charter->missingFields())->toContain('Presupuesto preliminar', 'Sponsor');
});

it('propone las fechas planificadas del proyecto al redactar el acta (FR-009)', function (): void {
    $this->actingAs($this->manager)
        ->get(route('charter.show', $this->project))
        ->assertOk()
        ->assertSee('Redactar el acta')
        ->assertSee('value="'.$this->project->planned_start->toDateString().'"', false)
        ->assertSee('value="'.$this->project->planned_end->toDateString().'"', false);
});

it('guarda todos los campos, convierte el presupuesto y separa las listas por línea (R7, R9)', function (): void {
    $this->actingAs($this->manager)
        ->put(route('charter.update', $this->project), charterPayload(['sponsor_id' => (string) $this->sponsor->getKey()]))
        ->assertRedirect(route('charter.show', $this->project));

    $charter = ProjectCharter::query()->firstOrFail();
    expect($charter->preliminary_budget_cents)->toBe(1_250_050)
        ->and($charter->preliminary_start->toDateString())->toBe('2027-01-04')
        ->and($charter->assumptions)->toBe(['El equipo está disponible.', 'La PMO valida cada fase.'])
        ->and($charter->constraints)->toBe(['Presupuesto cerrado.'])
        ->and($charter->sponsor_id)->toBe((string) $this->sponsor->getKey())
        ->and($charter->missingFields())->toBe([])
        ->and($this->sponsor->fresh()->used)->toBeTrue();

    $this->actingAs($this->manager)
        ->put(route('charter.update', $this->project), charterPayload(['version' => 1, 'objective' => 'Objetivo ajustado.']))
        ->assertRedirect(route('charter.show', $this->project));

    expect($charter->fresh()->objective)->toBe('Objetivo ajustado.')
        ->and($charter->fresh()->version)->toBe(2);
});

it('valida fechas, presupuesto, sponsor y listas (FR-010, R7, R9)', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->from(route('charter.show', $this->project))
        ->put(route('charter.update', $this->project), charterPayload($overrides))
        ->assertRedirect(route('charter.show', $this->project))
        ->assertSessionHasErrors($field);

    expect(ProjectCharter::query()->count())->toBe(0);
})->with([
    'fin antes del inicio' => [['preliminary_end' => '2026-12-31'], 'preliminary_end'],
    'presupuesto cero' => [['preliminary_budget' => '0'], 'preliminary_budget'],
    'presupuesto con tres decimales' => [['preliminary_budget' => '10,555'], 'preliminary_budget'],
    'sponsor que no existe' => [['sponsor_id' => '64b7f0c2a1b2c3d4e5f60718'], 'sponsor_id'],
    'más de 20 supuestos' => [['assumptions' => implode("\n", array_fill(0, 21, 'Supuesto'))], 'assumptions'],
    'restricción de más de 300' => [['constraints' => str_repeat('r', 301)], 'constraints'],
]);

it('no acepta como sponsor a un interesado inactivo ni de otro proyecto (FR-003, FR-009)', function (): void {
    $inactive = createStakeholderFor($this->project, ['status' => 'inactive', 'deactivated_on' => now()->startOfDay(), 'deactivation_reason' => 'Salió']);
    $foreign = createStakeholderFor(initiationProject($this->manager));

    foreach ([$inactive, $foreign] as $candidate) {
        $this->actingAs($this->manager)
            ->put(route('charter.update', $this->project), charterPayload(['sponsor_id' => (string) $candidate->getKey()]))
            ->assertSessionHasErrors('sponsor_id');
    }

    expect(ProjectCharter::query()->count())->toBe(0);
});

it('rechaza una versión desactualizada y conserva el texto del formulario (R2)', function (): void {
    ProjectCharter::factory()->forProject($this->project)->create(['version' => 3]);

    $this->actingAs($this->manager)
        ->from(route('charter.show', $this->project))
        ->put(route('charter.update', $this->project), charterPayload(['version' => 2, 'objective' => 'Mi texto largo sin guardar']))
        ->assertRedirect(route('charter.show', $this->project))
        ->assertSessionHas('error', 'El acta cambió mientras la editabas. Revisa la versión actual y vuelve a intentarlo.')
        ->assertSessionHasInput('objective', 'Mi texto largo sin guardar');

    expect(ProjectCharter::query()->firstOrFail()->objective)->not->toBe('Mi texto largo sin guardar');
});

it('responde 403 al guardar el acta fuera de Inicio (FR-015)', function (): void {
    $project = initiationProject($this->manager, phase: Phase::Planning);

    $this->actingAs($this->manager)
        ->put(route('charter.update', $project), charterPayload())
        ->assertForbidden();

    $this->actingAs($this->manager)
        ->get(route('charter.show', $project))
        ->assertOk()
        ->assertDontSee('Guardar borrador');
});

it('audita cada guardado con el valor anterior y el nuevo (FR-020)', function (): void {
    $this->actingAs($this->manager)->put(route('charter.update', $this->project), charterPayload(['objective' => 'Primero']));
    $this->actingAs($this->manager)->put(route('charter.update', $this->project), charterPayload(['version' => 1, 'objective' => 'Segundo']));

    $entries = AuditLog::query()->where('action', 'charter.saved')->orderBy('created_at')->get();
    expect($entries)->toHaveCount(2)
        ->and($entries[0]->before)->toBeNull()
        ->and($entries[1]->before['objective'])->toBe('Primero')
        ->and($entries[1]->after['objective'])->toBe('Segundo');
});
