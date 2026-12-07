<?php

use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\ProjectPlan;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = planningProject($this->manager);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function approachPayload(array $overrides = []): array
{
    return array_merge([
        'version' => 0,
        'approach' => 'agile',
        'approach_rationale' => 'Los requisitos cambian con frecuencia y queremos entregar por iteraciones.',
    ], $overrides);
}

it('elige cada enfoque con su justificación y completa el entregable (FR-001)', function (string $approach): void {
    $project = planningProject($this->manager);

    $this->actingAs($this->manager)
        ->put(route('planning.approach', $project), approachPayload(['approach' => $approach]))
        ->assertRedirect(route('planning.show', $project))
        ->assertSessionHas('status');

    $plan = ProjectPlan::query()->where('project_id', (string) $project->getKey())->firstOrFail();
    expect($plan->approach->value)->toBe($approach)
        ->and($plan->approach_rationale)->toStartWith('Los requisitos cambian')
        ->and($plan->version)->toBe(2)
        ->and(planningStatuses($project)['development_approach'])->toBe('completed');

    $evidence = collect($project->fresh()->deliverables)->firstWhere('key', 'development_approach')['evidence'];
    expect($evidence['url'])->toEndWith('/proyectos/'.$project->getKey().'/planificacion');
})->with(['predictive', 'agile', 'hybrid']);

it('muestra cada error de validación junto al campo (ProjectPlan.approach_rationale)', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->from(route('planning.show', $this->project))
        ->put(route('planning.approach', $this->project), approachPayload($overrides))
        ->assertRedirect(route('planning.show', $this->project))
        ->assertSessionHasErrors($field);

    expect(ProjectPlan::query()->count())->toBe(0);
})->with([
    'justificación vacía' => [['approach_rationale' => ''], 'approach_rationale'],
    'justificación de más de 2000' => [['approach_rationale' => str_repeat('a', 2001)], 'approach_rationale'],
    'enfoque desconocido' => [['approach' => 'cascada'], 'approach'],
    'sin enfoque' => [['approach' => ''], 'approach'],
    'sin versión' => [['version' => ''], 'version'],
]);

it('cambiar el enfoque conserva los datos del otro modelo y audita el valor anterior y el nuevo (FR-002)', function (): void {
    $plan = createPlanFor($this->project, [
        'approach' => 'predictive',
        'approach_rationale' => 'Alcance estable.',
        'scope_items' => [planScopeItem(['name' => 'Plataforma']), planScopeItem(['name' => 'Gestión'])],
    ]);

    $this->actingAs($this->manager)
        ->put(route('planning.approach', $this->project), approachPayload(['version' => $plan->version]))
        ->assertRedirect(route('planning.show', $this->project));

    $fresh = $plan->fresh();
    expect($fresh->approach->value)->toBe('agile')
        ->and($fresh->scope_items)->toHaveCount(2);

    $entry = AuditLog::query()->where('action', 'plan.approach_set')->firstOrFail();
    expect($entry->before['approach'])->toBe('predictive')
        ->and($entry->after['approach'])->toBe('agile')
        ->and($entry->after['approach_rationale'])->toStartWith('Los requisitos cambian');
});

it('avisa en el resumen de los elementos que dejarían de usarse al cambiar de enfoque', function (): void {
    createPlanFor($this->project, [
        'approach' => 'predictive',
        'approach_rationale' => 'Alcance estable.',
        'scope_items' => [planScopeItem(['name' => 'Plataforma']), planScopeItem(['name' => 'Gestión'])],
    ]);

    $this->actingAs($this->manager)
        ->get(route('planning.show', $this->project))
        ->assertOk()
        ->assertSee('2 elementos de la EDT dejarán de usarse')
        ->assertSee('se conservan');
});

it('lista los 8 entregables con su estado y enlace en el resumen', function (): void {
    $project = planningProject($this->manager, ['development_approach' => 'completed']);

    $response = $this->actingAs($this->manager)->get(route('planning.show', $project))->assertOk();

    $response->assertSee('Enfoque de desarrollo')
        ->assertSee('Alcance y EDT o backlog')
        ->assertSee('Cronograma con hitos')
        ->assertSee('Presupuesto y línea base de costos')
        ->assertSee('Matriz RACI')
        ->assertSee('Registro de riesgos')
        ->assertSee('Plan de comunicaciones')
        ->assertSee('Criterios de calidad y de aceptación')
        ->assertSee('Completo')
        ->assertSee('Pendiente')
        ->assertSee('Abiertas');
});

it('rechaza una versión desactualizada y conserva lo escrito (R15)', function (): void {
    createPlanFor($this->project, ['version' => 4]);

    $this->actingAs($this->manager)
        ->from(route('planning.show', $this->project))
        ->put(route('planning.approach', $this->project), approachPayload(['version' => 2, 'approach_rationale' => 'Mi justificación larga sin guardar']))
        ->assertRedirect(route('planning.show', $this->project))
        ->assertSessionHas('error', 'La planificación cambió mientras la editabas. Revisa la versión actual y vuelve a intentarlo.')
        ->assertSessionHasInput('approach_rationale', 'Mi justificación larga sin guardar');

    expect(ProjectPlan::query()->firstOrFail()->approach)->toBeNull();
});

it('rechaza el primer guardado con una versión distinta de 0', function (): void {
    $this->actingAs($this->manager)
        ->put(route('planning.approach', $this->project), approachPayload(['version' => 3]))
        ->assertSessionHas('error');

    expect(ProjectPlan::query()->count())->toBe(0);
});

describe('aislamiento de las rutas de la planificación (SC-005)', function (): void {
    it('deja al Superadmin ver el resumen sin botón y le responde 403 al escribir (FR-025)', function (): void {
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($superadmin)
            ->get(route('planning.show', $this->project))
            ->assertOk()
            ->assertDontSee('data-open-dialog="dlg-approach"', false);

        $this->actingAs($superadmin)->put(route('planning.approach', $this->project), approachPayload())->assertForbidden();
    });

    it('responde 403 a un gerente ajeno', function (): void {
        $other = User::factory()->manager()->create();

        $this->actingAs($other)->get(route('planning.show', $this->project))->assertForbidden();
        $this->actingAs($other)->put(route('planning.approach', $this->project), approachPayload())->assertForbidden();
    });

    it('responde 403 con el proyecto En pausa', function (): void {
        $paused = planningProject($this->manager, [], ProjectStatus::Paused);

        $this->actingAs($this->manager)->put(route('planning.approach', $paused), approachPayload())->assertForbidden();
        $this->actingAs($this->manager)->get(route('planning.show', $paused))->assertOk();
    });
});
