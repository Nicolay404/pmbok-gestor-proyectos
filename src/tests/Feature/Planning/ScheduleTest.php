<?php

use App\Models\AuditLog;
use App\Models\Project;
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
        'scope_items' => [planScopeItem(['id' => 'e1', 'name' => 'Plataforma web'])],
    ]);
    $this->start = $this->project->planned_start->copy();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function activityPayload($start, array $overrides = []): array
{
    return array_merge([
        'version' => 1,
        'name' => 'Diseño',
        'is_milestone' => '0',
        'start' => $start->copy()->addDays(1)->toDateString(),
        'end' => $start->copy()->addDays(10)->toDateString(),
        'scope_item_id' => 'e1',
    ], $overrides);
}

function planRows(Project $project): array
{
    return ProjectPlan::query()->where('project_id', (string) $project->getKey())->firstOrFail()->activityRows();
}

it('crea una actividad con fechas y alcance opcional, y la edita (FR-007)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('schedule.activities.store', $this->project), activityPayload($this->start))
        ->assertRedirect(route('schedule.index', $this->project))
        ->assertSessionHas('status');

    $rows = planRows($this->project);
    expect($rows)->toHaveCount(1)
        ->and($rows[0]['name'])->toBe('Diseño')
        ->and($rows[0]['scope_item_id'])->toBe('e1')
        ->and($rows[0]['is_milestone'])->toBeFalse()
        ->and($rows[0]['start']->toDateString())->toBe($this->start->copy()->addDays(1)->toDateString());

    $this->actingAs($this->manager)
        ->put(route('schedule.activities.update', [$this->project, $rows[0]['id']]), activityPayload($this->start, ['version' => 2, 'name' => 'Diseño detallado', 'scope_item_id' => '']))
        ->assertRedirect(route('schedule.index', $this->project));

    $updated = planRows($this->project)[0];
    expect($updated['name'])->toBe('Diseño detallado')
        ->and($updated['scope_item_id'])->toBeNull();
});

it('muestra cada error de validación junto al campo (Activity.name, Activity.end, Activity.scope_item_id)', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->from(route('schedule.index', $this->project))
        ->post(route('schedule.activities.store', $this->project), activityPayload($this->start, $overrides))
        ->assertRedirect(route('schedule.index', $this->project))
        ->assertSessionHasErrors($field);

    expect(planRows($this->project))->toBe([]);
})->with([
    'nombre vacío' => [['name' => ''], 'name'],
    'nombre de más de 160' => [['name' => str_repeat('a', 161)], 'name'],
    'sin inicio' => [['start' => ''], 'start'],
    'fecha inválida' => [['start' => 'ayer'], 'start'],
    'fin anterior al inicio' => [['end' => '2020-01-01'], 'end'],
    'alcance de otro proyecto' => [['scope_item_id' => 'de-otro-proyecto'], 'scope_item_id'],
    'actividad sin fin' => [['end' => ''], 'end'],
]);

it('guarda un hito con una sola fecha (Activity.is_milestone)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('schedule.activities.store', $this->project), [
            'version' => 1, 'name' => 'Entrega del MVP', 'is_milestone' => '1', 'start' => $this->start->copy()->addDays(20)->toDateString(),
        ])
        ->assertRedirect(route('schedule.index', $this->project));

    $row = planRows($this->project)[0];
    expect($row['is_milestone'])->toBeTrue()
        ->and($row['start']->toDateString())->toBe($row['end']->toDateString());
});

it('rechaza una dependencia no cumplida y un ciclo, nombrando la actividad (FR-008)', function (): void {
    $this->actingAs($this->manager)->post(route('schedule.activities.store', $this->project), activityPayload($this->start));
    $diseno = planRows($this->project)[0];

    $this->actingAs($this->manager)
        ->post(route('schedule.activities.store', $this->project), activityPayload($this->start, [
            'version' => 2, 'name' => 'Desarrollo', 'start' => $this->start->copy()->addDays(5)->toDateString(),
            'end' => $this->start->copy()->addDays(20)->toDateString(), 'predecessor_ids' => [$diseno['id']],
        ]))
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Diseño'));

    $this->actingAs($this->manager)
        ->post(route('schedule.activities.store', $this->project), activityPayload($this->start, [
            'version' => 2, 'name' => 'Desarrollo', 'start' => $this->start->copy()->addDays(10)->toDateString(),
            'end' => $this->start->copy()->addDays(20)->toDateString(), 'predecessor_ids' => [$diseno['id']],
        ]))
        ->assertRedirect(route('schedule.index', $this->project));

    // Diseño pasaría a depender de Desarrollo, que ya depende de Diseño: ciclo.
    $desarrollo = planRows($this->project)[1];
    $this->actingAs($this->manager)
        ->put(route('schedule.activities.update', [$this->project, $diseno['id']]), activityPayload($this->start, [
            'version' => 3, 'start' => $this->start->copy()->addDays(30)->toDateString(),
            'end' => $this->start->copy()->addDays(35)->toDateString(), 'predecessor_ids' => [$desarrollo['id']],
        ]))
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'ciclo'));

    expect(planRows($this->project))->toHaveCount(2);
});

it('rechaza mover una actividad si rompe a una sucesora y la nombra', function (): void {
    $a = planActivity(['id' => 'a', 'name' => 'Diseño', 'start' => $this->start->copy()->addDays(1), 'end' => $this->start->copy()->addDays(10), 'order' => 1]);
    $b = planActivity(['id' => 'b', 'name' => 'Pruebas', 'start' => $this->start->copy()->addDays(11), 'end' => $this->start->copy()->addDays(20), 'predecessor_ids' => ['a'], 'order' => 2]);
    $this->plan->update(['activities' => [$a, $b]]);

    $this->actingAs($this->manager)
        ->put(route('schedule.activities.update', [$this->project, 'a']), activityPayload($this->start, [
            'name' => 'Diseño', 'start' => $this->start->copy()->addDays(1)->toDateString(), 'end' => $this->start->copy()->addDays(15)->toDateString(),
        ]))
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Pruebas'));

    expect(planRows($this->project)[0]['end']->toDateString())->toBe($this->start->copy()->addDays(10)->toDateString());
});

it('rechaza eliminar una actividad con partidas o que es predecesora de otra (FR-013)', function (): void {
    $a = planActivity(['id' => 'a', 'name' => 'Diseño', 'start' => $this->start->copy()->addDays(1), 'end' => $this->start->copy()->addDays(10), 'order' => 1]);
    $b = planActivity(['id' => 'b', 'name' => 'Pruebas', 'start' => $this->start->copy()->addDays(11), 'end' => $this->start->copy()->addDays(20), 'predecessor_ids' => ['a'], 'order' => 2]);
    $this->plan->update(['activities' => [$a, $b], 'budget_lines' => [planBudgetLine('b', ['description' => 'Equipo de pruebas'])]]);

    $this->actingAs($this->manager)
        ->delete(route('schedule.activities.destroy', [$this->project, 'a']), ['version' => 1])
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Pruebas'));

    $this->actingAs($this->manager)
        ->delete(route('schedule.activities.destroy', [$this->project, 'b']), ['version' => 1])
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'partidas'));

    expect(planRows($this->project))->toHaveCount(2);

    $this->plan->update(['budget_lines' => []]);
    $this->actingAs($this->manager)->delete(route('schedule.activities.destroy', [$this->project, 'b']), ['version' => 1])
        ->assertRedirect(route('schedule.index', $this->project));
    $this->actingAs($this->manager)->delete(route('schedule.activities.destroy', [$this->project, 'a']), ['version' => 2])
        ->assertRedirect(route('schedule.index', $this->project));
    expect(planRows($this->project))->toBe([]);
});

it('avisa de fechas fuera del proyecto y de actividades sin alcance sin impedir guardar (FR-007, FR-010)', function (): void {
    $fuera = $this->project->planned_end->copy()->addMonths(2);

    $this->actingAs($this->manager)
        ->post(route('schedule.activities.store', $this->project), activityPayload($this->start, [
            'name' => 'Actividad tardía', 'start' => $fuera->toDateString(), 'end' => $fuera->copy()->addDays(5)->toDateString(), 'scope_item_id' => '',
        ]))
        ->assertRedirect(route('schedule.index', $this->project));

    expect(planRows($this->project))->toHaveCount(1);

    $this->actingAs($this->manager)
        ->get(route('schedule.index', $this->project))
        ->assertOk()
        ->assertSee('queda fuera de las fechas planificadas del proyecto')
        ->assertSee('no tiene elemento de alcance asociado');
});

it('completa schedule con una actividad y un hito, y lo reabre si deja de cumplirse (FR-024)', function (): void {
    $this->actingAs($this->manager)->post(route('schedule.activities.store', $this->project), activityPayload($this->start));
    expect(planningStatuses($this->project)['schedule'])->toBe('pending');

    $this->actingAs($this->manager)->post(route('schedule.activities.store', $this->project), [
        'version' => 2, 'name' => 'Entrega', 'is_milestone' => '1', 'start' => $this->start->copy()->addDays(12)->toDateString(),
    ]);
    expect(planningStatuses($this->project)['schedule'])->toBe('completed');

    $hito = planRows($this->project)[1];
    $this->actingAs($this->manager)->delete(route('schedule.activities.destroy', [$this->project, $hito['id']]), ['version' => 3]);
    expect(planningStatuses($this->project)['schedule'])->toBe('pending');
});

it('audita cada cambio con el valor anterior y el nuevo (FR-026)', function (): void {
    $this->actingAs($this->manager)->post(route('schedule.activities.store', $this->project), activityPayload($this->start));
    $row = planRows($this->project)[0];
    $this->actingAs($this->manager)->put(route('schedule.activities.update', [$this->project, $row['id']]), activityPayload($this->start, ['version' => 2, 'name' => 'Renombrada']));
    $this->actingAs($this->manager)->delete(route('schedule.activities.destroy', [$this->project, $row['id']]), ['version' => 3]);

    $created = AuditLog::query()->where('action', 'activity.created')->firstOrFail();
    $updated = AuditLog::query()->where('action', 'activity.updated')->firstOrFail();
    $deleted = AuditLog::query()->where('action', 'activity.deleted')->firstOrFail();

    expect($created->before)->toBeNull()
        ->and($created->after['name'])->toBe('Diseño')
        ->and($updated->before['name'])->toBe('Diseño')
        ->and($updated->after['name'])->toBe('Renombrada')
        ->and($deleted->before['name'])->toBe('Renombrada')
        ->and($deleted->after)->toBeNull();
});

it('rechaza una versión desactualizada y conserva el texto del formulario (R15)', function (): void {
    $this->actingAs($this->manager)
        ->from(route('schedule.index', $this->project))
        ->post(route('schedule.activities.store', $this->project), activityPayload($this->start, ['version' => 7, 'name' => 'Texto que no quiero perder']))
        ->assertSessionHas('error', 'La planificación cambió mientras la editabas. Revisa la versión actual y vuelve a intentarlo.')
        ->assertSessionHasInput('name', 'Texto que no quiero perder');

    expect(planRows($this->project))->toBe([]);
});

describe('aislamiento de las rutas del cronograma (SC-005)', function (): void {
    it('responde 403 a un gerente ajeno', function (): void {
        $other = User::factory()->manager()->create();

        $this->actingAs($other)->get(route('schedule.index', $this->project))->assertForbidden();
        $this->actingAs($other)->post(route('schedule.activities.store', $this->project), activityPayload($this->start))->assertForbidden();
    });

    it('responde 404 si la actividad no existe', function (): void {
        $this->actingAs($this->manager)->put(route('schedule.activities.update', [$this->project, 'no-existe']), activityPayload($this->start))->assertNotFound();
        $this->actingAs($this->manager)->delete(route('schedule.activities.destroy', [$this->project, 'no-existe']), ['version' => 1])->assertNotFound();
    });

    it('deja al Superadmin ver el cronograma sin botones y le responde 403 al escribir', function (): void {
        $superadmin = User::factory()->superadmin()->create();
        $this->plan->update(['activities' => [planActivity(['name' => 'Diseño'])]]);

        $this->actingAs($superadmin)
            ->get(route('schedule.index', $this->project))
            ->assertOk()
            ->assertSee('Diseño')
            ->assertDontSee('data-open-dialog="dlg-activity-new', false);

        $this->actingAs($superadmin)->post(route('schedule.activities.store', $this->project), activityPayload($this->start))->assertForbidden();
    });
});
