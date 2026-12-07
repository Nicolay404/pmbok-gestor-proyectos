<?php

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\ProjectPlan;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = planningProject($this->manager);
    $this->plan = createPlanFor($this->project, [
        'approach' => 'predictive',
        'approach_rationale' => 'Alcance estable.',
        'activities' => [
            planActivity(['id' => 'a1', 'name' => 'Diseño', 'order' => 1]),
            planActivity(['id' => 'a2', 'name' => 'Desarrollo', 'order' => 2]),
        ],
    ]);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function linePayload(array $overrides = []): array
{
    return array_merge([
        'version' => 1,
        'activity_id' => 'a1',
        'category' => 'personnel',
        'description' => 'Equipo de diseño',
        'amount' => '12500,50',
    ], $overrides);
}

function budgetLines(Project $project): array
{
    return ProjectPlan::query()->where('project_id', (string) $project->getKey())->firstOrFail()->budget_lines;
}

it('registra una partida con su actividad y convierte el importe a centavos (BudgetLine.amount_cents)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('budget.lines.store', $this->project), linePayload())
        ->assertRedirect(route('budget.index', $this->project))
        ->assertSessionHas('status');

    $line = budgetLines($this->project)[0];
    expect($line['activity_id'])->toBe('a1')
        ->and($line['category'])->toBe('personnel')
        ->and($line['description'])->toBe('Equipo de diseño')
        ->and($line['amount_cents'])->toBe(1_250_050);
});

it('muestra cada error de validación junto al campo (importe, descripción, categoría y actividad)', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->from(route('budget.index', $this->project))
        ->post(route('budget.lines.store', $this->project), linePayload($overrides))
        ->assertRedirect(route('budget.index', $this->project))
        ->assertSessionHasErrors($field);

    expect(budgetLines($this->project))->toBe([]);
})->with([
    'importe cero' => [['amount' => '0'], 'amount'],
    'importe negativo' => [['amount' => '-100'], 'amount'],
    'importe con 3 decimales' => [['amount' => '10,555'], 'amount'],
    'importe no numérico' => [['amount' => 'mucho'], 'amount'],
    'importe sobre el máximo' => [['amount' => '1000000000'], 'amount'],
    'sin importe' => [['amount' => ''], 'amount'],
    'descripción vacía' => [['description' => ''], 'description'],
    'descripción de más de 200' => [['description' => str_repeat('a', 201)], 'description'],
    'categoría desconocida' => [['category' => 'viajes'], 'category'],
    'actividad de otro proyecto' => [['activity_id' => 'de-otro-proyecto'], 'activity_id'],
    'sin actividad' => [['activity_id' => ''], 'activity_id'],
]);

it('edita y elimina una partida', function (): void {
    $this->plan->update(['budget_lines' => [planBudgetLine('a1', ['id' => 'l1', 'description' => 'Original'])]]);

    $this->actingAs($this->manager)
        ->put(route('budget.lines.update', [$this->project, 'l1']), linePayload(['description' => 'Editada', 'category' => 'software', 'activity_id' => 'a2']))
        ->assertRedirect(route('budget.index', $this->project));

    $line = budgetLines($this->project)[0];
    expect($line['description'])->toBe('Editada')
        ->and($line['category'])->toBe('software')
        ->and($line['activity_id'])->toBe('a2');

    $this->actingAs($this->manager)
        ->delete(route('budget.lines.destroy', [$this->project, 'l1']), ['version' => 2])
        ->assertRedirect(route('budget.index', $this->project));
    expect(budgetLines($this->project))->toBe([]);
});

it('muestra el total, los subtotales y la diferencia frente al presupuesto preliminar del acta (FR-012)', function (): void {
    ProjectCharter::factory()->forProject($this->project)->create(['preliminary_budget_cents' => 500_000]);
    $this->plan->update(['budget_lines' => [
        planBudgetLine('a1', ['category' => 'personnel', 'amount_cents' => 300_050, 'description' => 'Equipo de diseño']),
        planBudgetLine('a1', ['category' => 'software', 'amount_cents' => 100_000, 'description' => 'Licencias']),
        planBudgetLine('a2', ['category' => 'personnel', 'amount_cents' => 200_000, 'description' => 'Equipo de desarrollo']),
    ]]);

    $this->actingAs($this->manager)
        ->get(route('budget.index', $this->project))
        ->assertOk()
        ->assertSee('US$ 6.000,50')
        ->assertSee('US$ 5.000,50')
        ->assertSee('US$ 4.000,50')
        ->assertSee('US$ 1.000,00')
        ->assertSee('Personal')
        ->assertSee('Software y licencias')
        ->assertSee('Supera el presupuesto preliminar del acta')
        ->assertSee('US$ 1.000,50')
        ->assertSee('20,01 %');
});

it('sin acta no muestra diferencia y lo explica', function (): void {
    $this->plan->update(['budget_lines' => [planBudgetLine('a1')]]);

    $this->actingAs($this->manager)
        ->get(route('budget.index', $this->project))
        ->assertOk()
        ->assertSee('El acta de constitución no tiene presupuesto preliminar');
});

it('el aviso de que se supera el presupuesto preliminar no impide guardar (FR-012)', function (): void {
    ProjectCharter::factory()->forProject($this->project)->create(['preliminary_budget_cents' => 100_000]);

    $this->actingAs($this->manager)
        ->post(route('budget.lines.store', $this->project), linePayload(['amount' => '5000']))
        ->assertRedirect(route('budget.index', $this->project));

    expect(budgetLines($this->project))->toHaveCount(1);
});

it('explica que primero se crean las actividades si el cronograma está vacío', function (): void {
    $this->plan->update(['activities' => []]);

    $this->actingAs($this->manager)
        ->get(route('budget.index', $this->project))
        ->assertOk()
        ->assertSee('primero las actividades del cronograma');
});

it('completa cost_baseline con una partida y lo reabre si deja de cumplirse (FR-024)', function (): void {
    $this->actingAs($this->manager)->post(route('budget.lines.store', $this->project), linePayload());
    expect(planningStatuses($this->project)['cost_baseline'])->toBe('completed');

    $line = budgetLines($this->project)[0];
    $this->actingAs($this->manager)->delete(route('budget.lines.destroy', [$this->project, $line['id']]), ['version' => 2]);
    expect(planningStatuses($this->project)['cost_baseline'])->toBe('pending');
});

it('audita cada cambio con el valor anterior y el nuevo (FR-026)', function (): void {
    $this->actingAs($this->manager)->post(route('budget.lines.store', $this->project), linePayload());
    $line = budgetLines($this->project)[0];
    $this->actingAs($this->manager)->put(route('budget.lines.update', [$this->project, $line['id']]), linePayload(['version' => 2, 'amount' => '20000']));
    $this->actingAs($this->manager)->delete(route('budget.lines.destroy', [$this->project, $line['id']]), ['version' => 3]);

    $created = AuditLog::query()->where('action', 'budget_line.created')->firstOrFail();
    $updated = AuditLog::query()->where('action', 'budget_line.updated')->firstOrFail();
    $deleted = AuditLog::query()->where('action', 'budget_line.deleted')->firstOrFail();

    expect($created->before)->toBeNull()
        ->and($created->after['amount_cents'])->toBe(1_250_050)
        ->and($updated->before['amount_cents'])->toBe(1_250_050)
        ->and($updated->after['amount_cents'])->toBe(2_000_000)
        ->and($deleted->before['amount_cents'])->toBe(2_000_000)
        ->and($deleted->after)->toBeNull();
});

it('rechaza una versión desactualizada y conserva el texto del formulario (R15)', function (): void {
    $this->actingAs($this->manager)
        ->from(route('budget.index', $this->project))
        ->post(route('budget.lines.store', $this->project), linePayload(['version' => 9, 'description' => 'Texto que no quiero perder']))
        ->assertSessionHas('error', 'La planificación cambió mientras la editabas. Revisa la versión actual y vuelve a intentarlo.')
        ->assertSessionHasInput('description', 'Texto que no quiero perder');

    expect(budgetLines($this->project))->toBe([]);
});

describe('aislamiento de las rutas del presupuesto (SC-005)', function (): void {
    it('responde 403 a un gerente ajeno', function (): void {
        $other = User::factory()->manager()->create();

        $this->actingAs($other)->get(route('budget.index', $this->project))->assertForbidden();
        $this->actingAs($other)->post(route('budget.lines.store', $this->project), linePayload())->assertForbidden();
    });

    it('responde 404 si la partida no existe', function (): void {
        $this->actingAs($this->manager)->put(route('budget.lines.update', [$this->project, 'no-existe']), linePayload())->assertNotFound();
        $this->actingAs($this->manager)->delete(route('budget.lines.destroy', [$this->project, 'no-existe']), ['version' => 1])->assertNotFound();
    });

    it('deja al Superadmin ver el presupuesto sin botones y le responde 403 al escribir', function (): void {
        $superadmin = User::factory()->superadmin()->create();
        $this->plan->update(['budget_lines' => [planBudgetLine('a1', ['description' => 'Equipo de diseño'])]]);

        $this->actingAs($superadmin)
            ->get(route('budget.index', $this->project))
            ->assertOk()
            ->assertSee('Equipo de diseño')
            ->assertDontSee('data-open-dialog="dlg-line-new', false);

        $this->actingAs($superadmin)->post(route('budget.lines.store', $this->project), linePayload())->assertForbidden();
    });
});
