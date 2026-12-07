<?php

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\Planning\ScopeTree;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = planningProject($this->manager);
    $this->plan = createPlanFor($this->project, ['approach' => 'hybrid', 'approach_rationale' => 'Parte estable y parte cambiante.']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function itemPayload(array $overrides = []): array
{
    return array_merge(['version' => 1, 'kind' => 'wbs', 'name' => 'Plataforma web'], $overrides);
}

function currentPlan(Project $project): ProjectPlan
{
    return ProjectPlan::query()->where('project_id', (string) $project->getKey())->firstOrFail();
}

it('crea elementos y subelementos de la EDT con código y marca de paquete de trabajo (FR-003)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('scope.items.store', $this->project), itemPayload(['description' => 'Portal para estudiantes']))
        ->assertRedirect(route('scope.index', $this->project))
        ->assertSessionHas('status');

    $root = currentPlan($this->project)->scope_items[0];

    $this->actingAs($this->manager)
        ->post(route('scope.items.store', $this->project), itemPayload(['version' => 2, 'name' => 'Matrícula', 'parent_id' => $root['id']]))
        ->assertRedirect(route('scope.index', $this->project));

    $plan = currentPlan($this->project);
    expect($plan->scope_items)->toHaveCount(2)
        ->and($plan->version)->toBe(3)
        ->and(ScopeTree::codes($plan->scope_items))->toBe([$root['id'] => '1', $plan->scope_items[1]['id'] => '1.1']);

    $this->actingAs($this->manager)
        ->get(route('scope.index', $this->project))
        ->assertOk()
        ->assertSee('Plataforma web')
        ->assertSee('1.1')
        ->assertSee('Paquete de trabajo');
});

it('muestra cada error de validación junto al campo (ScopeItem.name y demás)', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->from(route('scope.index', $this->project))
        ->post(route('scope.items.store', $this->project), itemPayload($overrides))
        ->assertRedirect(route('scope.index', $this->project))
        ->assertSessionHasErrors($field);

    expect(currentPlan($this->project)->scope_items)->toBe([]);
})->with([
    'nombre vacío' => [['name' => ''], 'name'],
    'nombre de más de 160' => [['name' => str_repeat('a', 161)], 'name'],
    'descripción de más de 1000' => [['description' => str_repeat('a', 1001)], 'description'],
    'criterio de más de 500' => [['kind' => 'backlog', 'acceptance_criterion' => str_repeat('a', 501)], 'acceptance_criterion'],
    'estimación 0' => [['kind' => 'backlog', 'estimate' => 0], 'estimate'],
    'estimación 1000' => [['kind' => 'backlog', 'estimate' => 1000], 'estimate'],
    'tipo desconocido' => [['kind' => 'epica'], 'kind'],
]);

it('guarda la declaración de alcance (ProjectPlan.scope_statement)', function (): void {
    $this->actingAs($this->manager)
        ->put(route('scope.statement', $this->project), ['version' => 1, 'included' => 'Portal web de matrículas.', 'excluded' => 'Aplicación móvil.'])
        ->assertRedirect(route('scope.index', $this->project));

    expect(currentPlan($this->project)->scope_statement)->toBe(['included' => 'Portal web de matrículas.', 'excluded' => 'Aplicación móvil.']);

    $this->actingAs($this->manager)
        ->put(route('scope.statement', $this->project), ['version' => 2, 'included' => str_repeat('a', 4001)])
        ->assertSessionHasErrors('included');
});

it('edita un elemento sin cambiar su tipo ni su posición', function (): void {
    $this->actingAs($this->manager)->post(route('scope.items.store', $this->project), itemPayload());
    $item = currentPlan($this->project)->scope_items[0];

    $this->actingAs($this->manager)
        ->put(route('scope.items.update', [$this->project, $item['id']]), itemPayload(['version' => 2, 'name' => 'Plataforma digital', 'kind' => 'backlog']))
        ->assertRedirect(route('scope.index', $this->project));

    $updated = currentPlan($this->project)->scope_items[0];
    expect($updated['name'])->toBe('Plataforma digital')
        ->and($updated['kind'])->toBe('wbs')
        ->and($updated['position'])->toBe(1);
});

it('cambia de padre y rechaza mover bajo un descendiente', function (): void {
    $a = planScopeItem(['id' => 'a', 'name' => 'Producto', 'position' => 1]);
    $a1 = planScopeItem(['id' => 'a1', 'name' => 'Diseño', 'parent_id' => 'a', 'position' => 1]);
    $b = planScopeItem(['id' => 'b', 'name' => 'Gestión', 'position' => 2]);
    $this->plan->update(['scope_items' => [$a, $a1, $b]]);

    $this->actingAs($this->manager)
        ->post(route('scope.items.move', [$this->project, 'a1']), ['version' => 1, 'parent_id' => 'b'])
        ->assertRedirect(route('scope.index', $this->project));
    expect(ScopeTree::codes(currentPlan($this->project)->scope_items)['a1'])->toBe('2.1');

    $this->actingAs($this->manager)
        ->post(route('scope.items.move', [$this->project, 'b']), ['version' => 2, 'parent_id' => 'a1'])
        ->assertSessionHas('error');
    expect(ScopeTree::codes(currentPlan($this->project)->scope_items)['b'])->toBe('2');

    $this->actingAs($this->manager)
        ->post(route('scope.items.move', [$this->project, 'a1']), ['version' => 2, 'parent_id' => 'root'])
        ->assertRedirect(route('scope.index', $this->project));
    expect(ScopeTree::codes(currentPlan($this->project)->scope_items)['a1'])->toBe('3');
});

it('rechaza eliminar un elemento con hijos o con actividades asociadas (FR-006)', function (): void {
    $a = planScopeItem(['id' => 'a', 'name' => 'Producto', 'position' => 1]);
    $a1 = planScopeItem(['id' => 'a1', 'name' => 'Diseño', 'parent_id' => 'a', 'position' => 1]);
    $actividad = planActivity(['name' => 'Taller de diseño', 'scope_item_id' => 'a1']);
    $this->plan->update(['scope_items' => [$a, $a1], 'activities' => [$actividad]]);

    $this->actingAs($this->manager)
        ->delete(route('scope.items.destroy', [$this->project, 'a']), ['version' => 1])
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'tiene elementos dentro'));

    $this->actingAs($this->manager)
        ->delete(route('scope.items.destroy', [$this->project, 'a1']), ['version' => 1])
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Taller de diseño'));

    expect(currentPlan($this->project)->scope_items)->toHaveCount(2);

    $this->plan->update(['activities' => []]);
    $this->actingAs($this->manager)
        ->delete(route('scope.items.destroy', [$this->project, 'a1']), ['version' => 1])
        ->assertRedirect(route('scope.index', $this->project));
    expect(currentPlan($this->project)->scope_items)->toHaveCount(1);
});

it('reordena el backlog con Subir y Bajar (FR-004)', function (): void {
    $items = [
        planScopeItem(['id' => 'x', 'kind' => 'backlog', 'name' => 'Primero', 'position' => 1]),
        planScopeItem(['id' => 'y', 'kind' => 'backlog', 'name' => 'Segundo', 'position' => 2]),
        planScopeItem(['id' => 'z', 'kind' => 'backlog', 'name' => 'Tercero', 'position' => 3]),
    ];
    $this->plan->update(['scope_items' => $items]);

    $this->actingAs($this->manager)
        ->post(route('scope.items.move', [$this->project, 'z']), ['version' => 1, 'direction' => 'up'])
        ->assertRedirect(route('scope.index', $this->project));

    expect(array_column(ScopeTree::backlog(currentPlan($this->project)->scope_items), 'id'))->toBe(['x', 'z', 'y']);

    $this->actingAs($this->manager)
        ->get(route('scope.index', $this->project))
        ->assertSeeInOrder(['Primero', 'Tercero', 'Segundo'])
        ->assertSee('Subir')
        ->assertSee('Bajar');
});

it('crea elementos de backlog con criterio de aceptación y estimación', function (): void {
    $this->actingAs($this->manager)
        ->post(route('scope.items.store', $this->project), itemPayload([
            'kind' => 'backlog', 'name' => 'Matricularse en línea', 'acceptance_criterion' => 'El estudiante recibe un comprobante.', 'estimate' => 8,
        ]))
        ->assertRedirect(route('scope.index', $this->project));

    $item = currentPlan($this->project)->scope_items[0];
    expect($item['kind'])->toBe('backlog')
        ->and($item['estimate'])->toBe(8)
        ->and($item['acceptance_criterion'])->toBe('El estudiante recibe un comprobante.')
        ->and($item['parent_id'])->toBeNull();
});

it('rechaza el tipo de elemento que el enfoque no admite y no admite ninguno sin enfoque (FR-002)', function (): void {
    $this->plan->update(['approach' => 'predictive']);
    $this->actingAs($this->manager)
        ->post(route('scope.items.store', $this->project), itemPayload(['kind' => 'backlog', 'name' => 'Historia']))
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'no admite'));

    $this->plan->update(['approach' => 'agile']);
    $this->actingAs($this->manager)
        ->post(route('scope.items.store', $this->project), itemPayload(['kind' => 'wbs']))
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'no admite'));

    $this->plan->update(['approach' => null]);
    $this->actingAs($this->manager)
        ->post(route('scope.items.store', $this->project), itemPayload())
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Elige primero el enfoque'));

    expect(currentPlan($this->project)->scope_items)->toBe([]);
});

it('completa scope_wbs con la declaración y un elemento, y lo reabre si deja de cumplirse (FR-024)', function (): void {
    $this->actingAs($this->manager)->put(route('scope.statement', $this->project), ['version' => 1, 'included' => 'Portal web.']);
    expect(planningStatuses($this->project)['scope_wbs'])->toBe('pending');

    $this->actingAs($this->manager)->post(route('scope.items.store', $this->project), itemPayload(['version' => 2]));
    expect(planningStatuses($this->project)['scope_wbs'])->toBe('completed');

    $item = currentPlan($this->project)->scope_items[0];
    $this->actingAs($this->manager)->delete(route('scope.items.destroy', [$this->project, $item['id']]), ['version' => 3]);
    expect(planningStatuses($this->project)['scope_wbs'])->toBe('pending');
});

it('respeta los topes y la versión: conserva el texto del formulario', function (): void {
    config(['planning.limits.scope_items' => 1]);
    $this->actingAs($this->manager)->post(route('scope.items.store', $this->project), itemPayload());

    $this->actingAs($this->manager)
        ->from(route('scope.index', $this->project))
        ->post(route('scope.items.store', $this->project), itemPayload(['version' => 2, 'name' => 'Segundo']))
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'máximo'));

    $this->actingAs($this->manager)
        ->from(route('scope.index', $this->project))
        ->post(route('scope.items.store', $this->project), itemPayload(['version' => 1, 'name' => 'Texto que no quiero perder']))
        ->assertSessionHas('error', 'La planificación cambió mientras la editabas. Revisa la versión actual y vuelve a intentarlo.')
        ->assertSessionHasInput('name', 'Texto que no quiero perder');
});

it('audita cada cambio con el valor anterior y el nuevo (FR-026)', function (): void {
    $this->actingAs($this->manager)->put(route('scope.statement', $this->project), ['version' => 1, 'included' => 'Primero']);
    $this->actingAs($this->manager)->put(route('scope.statement', $this->project), ['version' => 2, 'included' => 'Segundo']);
    $this->actingAs($this->manager)->post(route('scope.items.store', $this->project), itemPayload(['version' => 3]));
    $item = currentPlan($this->project)->scope_items[0];
    $this->actingAs($this->manager)->put(route('scope.items.update', [$this->project, $item['id']]), itemPayload(['version' => 4, 'name' => 'Renombrado']));
    $this->actingAs($this->manager)->delete(route('scope.items.destroy', [$this->project, $item['id']]), ['version' => 5]);

    $statement = AuditLog::query()->where('action', 'plan.scope_statement_saved')->orderBy('occurred_at')->get();
    expect($statement)->toHaveCount(2)
        ->and($statement[1]->before['included'])->toBe('Primero')
        ->and($statement[1]->after['included'])->toBe('Segundo');

    $created = AuditLog::query()->where('action', 'scope_item.created')->firstOrFail();
    $updated = AuditLog::query()->where('action', 'scope_item.updated')->firstOrFail();
    $deleted = AuditLog::query()->where('action', 'scope_item.deleted')->firstOrFail();
    expect($created->before)->toBeNull()
        ->and($created->after['name'])->toBe('Plataforma web')
        ->and($updated->before['name'])->toBe('Plataforma web')
        ->and($updated->after['name'])->toBe('Renombrado')
        ->and($deleted->before['name'])->toBe('Renombrado')
        ->and($deleted->after)->toBeNull();
});

describe('aislamiento de las rutas del alcance (SC-005)', function (): void {
    it('responde 403 a un gerente ajeno', function (): void {
        $other = User::factory()->manager()->create();

        $this->actingAs($other)->get(route('scope.index', $this->project))->assertForbidden();
        $this->actingAs($other)->post(route('scope.items.store', $this->project), itemPayload())->assertForbidden();
        $this->actingAs($other)->put(route('scope.statement', $this->project), ['version' => 1])->assertForbidden();
    });

    it('responde 404 si el elemento no existe', function (): void {
        $this->actingAs($this->manager)->put(route('scope.items.update', [$this->project, 'no-existe']), itemPayload())->assertNotFound();
        $this->actingAs($this->manager)->delete(route('scope.items.destroy', [$this->project, 'no-existe']), ['version' => 1])->assertNotFound();
    });

    it('deja al Superadmin ver el alcance sin botones y le responde 403 al escribir', function (): void {
        $superadmin = User::factory()->superadmin()->create();
        $this->plan->update(['scope_items' => [planScopeItem(['name' => 'Plataforma web'])]]);

        $this->actingAs($superadmin)
            ->get(route('scope.index', $this->project))
            ->assertOk()
            ->assertSee('Plataforma web')
            ->assertDontSee('data-open-dialog="dlg-scope-new', false);

        $this->actingAs($superadmin)->post(route('scope.items.store', $this->project), itemPayload())->assertForbidden();
    });
});
