<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\TeamMember;
use App\Models\User;
use Database\Seeders\RiskCategorySeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    seedProjectCatalogs();
    (new RiskCategorySeeder)->run();

    $this->manager = User::factory()->manager()->create();
    $this->project = planningProject($this->manager);
    $this->member = TeamMember::factory()->forProject($this->project)->create(['name' => 'Ana Paredes']);
    $this->stakeholder = createStakeholderFor($this->project, ['name' => 'María Torres']);
    $this->category = RiskCategory::query()->where('name', 'Técnico')->firstOrFail();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function riskPayload(object $test, array $overrides = []): array
{
    return array_merge([
        'description' => 'El proveedor de pagos podría retrasar la integración.',
        'category_id' => (string) $test->category->getKey(),
        'probability' => 3,
        'impact' => 4,
        'response_strategy' => 'mitigate',
        'response_plan' => 'Acordar una API simulada y fechas de entrega por escrito.',
        'owner' => 'team_member:'.$test->member->getKey(),
    ], $overrides);
}

function risksOf(Project $project): array
{
    return Risk::query()->where('project_id', (string) $project->getKey())->get()->all();
}

it('registra un riesgo con severidad calculada, copia de la categoría y del responsable (FR-019)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('risks.store', $this->project), riskPayload($this))
        ->assertRedirect(route('risks.index', $this->project))
        ->assertSessionHas('status');

    $risk = risksOf($this->project)[0];
    expect($risk->severity)->toBe(12)
        ->and($risk->level->value)->toBe('medium')
        ->and($risk->category_name)->toBe('Técnico')
        ->and($risk->response_strategy->value)->toBe('mitigate')
        ->and($risk->owner)->toBe(['type' => 'team_member', 'id' => (string) $this->member->getKey(), 'name' => 'Ana Paredes'])
        ->and($risk->created_by)->toBe((string) $this->manager->getKey());
});

it('admite como responsable a un interesado activo del proyecto', function (): void {
    $this->actingAs($this->manager)
        ->post(route('risks.store', $this->project), riskPayload($this, ['owner' => 'stakeholder:'.$this->stakeholder->getKey()]))
        ->assertRedirect(route('risks.index', $this->project));

    expect(risksOf($this->project)[0]->owner)->toBe(['type' => 'stakeholder', 'id' => (string) $this->stakeholder->getKey(), 'name' => 'María Torres']);
});

it('muestra cada error de validación junto al campo (Risk.description, Risk.probability, Risk.impact...)', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->from(route('risks.index', $this->project))
        ->post(route('risks.store', $this->project), riskPayload($this, $overrides))
        ->assertRedirect(route('risks.index', $this->project))
        ->assertSessionHasErrors($field);

    expect(risksOf($this->project))->toBe([]);
})->with([
    'descripción vacía' => [['description' => ''], 'description'],
    'descripción de más de 1000' => [['description' => str_repeat('a', 1001)], 'description'],
    'probabilidad 0' => [['probability' => 0], 'probability'],
    'probabilidad 6' => [['probability' => 6], 'probability'],
    'impacto 0' => [['impact' => 0], 'impact'],
    'impacto no entero' => [['impact' => 'alto'], 'impact'],
    'estrategia desconocida' => [['response_strategy' => 'ignorar'], 'response_strategy'],
    'plan vacío' => [['response_plan' => ''], 'response_plan'],
    'plan de más de 1000' => [['response_plan' => str_repeat('a', 1001)], 'response_plan'],
    'sin responsable' => [['owner' => ''], 'owner'],
    'responsable con formato inválido' => [['owner' => 'cualquiera'], 'owner'],
    'sin categoría' => [['category_id' => ''], 'category_id'],
]);

it('rechaza un responsable que no es miembro activo ni interesado activo de este proyecto', function (): void {
    $left = TeamMember::factory()->forProject($this->project)->left()->create();
    $foreign = TeamMember::factory()->forProject(planningProject($this->manager))->create();
    $inactive = createStakeholderFor($this->project, ['status' => 'inactive', 'deactivated_on' => now()->startOfDay(), 'deactivation_reason' => 'Salió']);

    foreach (['team_member:'.$left->getKey(), 'team_member:'.$foreign->getKey(), 'stakeholder:'.$inactive->getKey(), 'team_member:no-existe'] as $owner) {
        $this->actingAs($this->manager)
            ->post(route('risks.store', $this->project), riskPayload($this, ['owner' => $owner]))
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'responsable'));
    }

    expect(risksOf($this->project))->toBe([]);
});

it('no acepta una categoría inactiva en riesgos nuevos pero la conserva en los existentes (FR-020)', function (): void {
    $risk = Risk::factory()->forProject($this->project)->create([
        'category_id' => (string) $this->category->getKey(), 'category_name' => 'Técnico', 'owner' => ['type' => 'team_member', 'id' => (string) $this->member->getKey(), 'name' => 'Ana Paredes'],
    ]);
    $this->category->update(['active' => false]);

    $this->actingAs($this->manager)
        ->from(route('risks.index', $this->project))
        ->post(route('risks.store', $this->project), riskPayload($this))
        ->assertSessionHasErrors('category_id');

    $this->actingAs($this->manager)
        ->put(route('risks.update', [$this->project, $risk]), riskPayload($this, ['description' => 'Descripción editada']))
        ->assertRedirect(route('risks.index', $this->project));

    expect($risk->fresh()->description)->toBe('Descripción editada')
        ->and($risk->fresh()->category_name)->toBe('Técnico');
});

it('recalcula la severidad al editar y audita el valor anterior y el nuevo (FR-026)', function (): void {
    $this->actingAs($this->manager)->post(route('risks.store', $this->project), riskPayload($this, ['probability' => 4, 'impact' => 5]));
    $risk = risksOf($this->project)[0];
    expect($risk->severity)->toBe(20)->and($risk->level->value)->toBe('high');

    $this->actingAs($this->manager)->put(route('risks.update', [$this->project, $risk]), riskPayload($this, ['probability' => 4, 'impact' => 2]));

    expect($risk->fresh()->severity)->toBe(8)
        ->and($risk->fresh()->level->value)->toBe('medium');

    $updated = AuditLog::query()->where('action', 'risk.updated')->firstOrFail();
    expect($updated->before['severity'])->toBe(20)
        ->and($updated->after['severity'])->toBe(8)
        ->and($updated->before['impact'])->toBe(5)
        ->and($updated->after['impact'])->toBe(2);

    $this->actingAs($this->manager)->delete(route('risks.destroy', [$this->project, $risk]));
    $deleted = AuditLog::query()->where('action', 'risk.deleted')->firstOrFail();
    expect($deleted->before['severity'])->toBe(8)
        ->and($deleted->after)->toBeNull()
        ->and(AuditLog::query()->where('action', 'risk.created')->firstOrFail()->before)->toBeNull();
});

it('ordena el registro por severidad y muestra el nivel con texto e icono', function (): void {
    foreach ([[1, 2, 'Riesgo bajo'], [5, 5, 'Riesgo alto'], [3, 3, 'Riesgo medio']] as [$probability, $impact, $text]) {
        Risk::factory()->forProject($this->project)->create([
            'description' => $text, 'probability' => $probability, 'impact' => $impact, 'severity' => $probability * $impact,
            'category_name' => 'Técnico', 'owner' => ['type' => 'team_member', 'id' => 'x', 'name' => 'Ana Paredes'],
        ]);
    }

    $this->actingAs($this->manager)
        ->get(route('risks.index', $this->project))
        ->assertOk()
        ->assertSeeInOrder(['Riesgo alto', 'Riesgo medio', 'Riesgo bajo'])
        ->assertSeeInOrder(['Alto', 'Medio', 'Bajo'])
        ->assertSee('25')
        ->assertSee('Técnico')
        ->assertSee('Ana Paredes');
});

it('completa risk_register con un riesgo y lo reabre al borrar el último (FR-024)', function (): void {
    $this->actingAs($this->manager)->post(route('risks.store', $this->project), riskPayload($this));
    expect(planningStatuses($this->project)['risk_register'])->toBe('completed');

    $this->actingAs($this->manager)->delete(route('risks.destroy', [$this->project, risksOf($this->project)[0]]));
    expect(planningStatuses($this->project)['risk_register'])->toBe('pending');
});

it('se puede modificar con las líneas base congeladas y en cualquier fase (FR-023)', function (): void {
    $execution = Project::factory()->managedBy($this->manager)->inPhase(Phase::Execution)->create();
    $member = TeamMember::factory()->forProject($execution)->create();
    createPlanFor($execution)->update(['status' => 'frozen', 'baseline_version' => 1]);

    $this->actingAs($this->manager)
        ->post(route('risks.store', $execution), riskPayload($this, ['owner' => 'team_member:'.$member->getKey()]))
        ->assertRedirect(route('risks.index', $execution));

    expect(risksOf($execution))->toHaveCount(1);
});

it('abre el diálogo de edición del riesgo elegido con sus datos', function (): void {
    $risk = Risk::factory()->forProject($this->project)->create(['description' => 'Riesgo de integración']);

    $this->actingAs($this->manager)
        ->get(route('risks.index', [$this->project, 'riesgo' => (string) $risk->getKey()]))
        ->assertOk()
        ->assertSee('dlg-risk-edit', false)
        ->assertSee('Riesgo de integración');
});

describe('aislamiento de las rutas de riesgos (SC-005)', function (): void {
    it('responde 403 a un gerente ajeno', function (): void {
        $other = User::factory()->manager()->create();

        $this->actingAs($other)->get(route('risks.index', $this->project))->assertForbidden();
        $this->actingAs($other)->post(route('risks.store', $this->project), riskPayload($this))->assertForbidden();
    });

    it('responde 404 si el riesgo es de otro proyecto', function (): void {
        $foreign = Risk::factory()->forProject(planningProject($this->manager))->create();

        $this->actingAs($this->manager)->put(route('risks.update', [$this->project, $foreign]), riskPayload($this))->assertNotFound();
        $this->actingAs($this->manager)->delete(route('risks.destroy', [$this->project, $foreign]))->assertNotFound();
        expect($foreign->fresh())->not->toBeNull();
    });

    it('deja al Superadmin ver el registro sin botones y le responde 403 al escribir', function (): void {
        $superadmin = User::factory()->superadmin()->create();
        Risk::factory()->forProject($this->project)->create(['description' => 'Riesgo visible']);

        $this->actingAs($superadmin)
            ->get(route('risks.index', $this->project))
            ->assertOk()
            ->assertSee('Riesgo visible')
            ->assertDontSee('data-open-dialog="dlg-risk-new', false);

        $this->actingAs($superadmin)->post(route('risks.store', $this->project), riskPayload($this))->assertForbidden();
    });
});
