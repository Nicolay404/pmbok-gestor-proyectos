<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\QualityCriterion;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = planningProject($this->manager);
    $this->plan = createPlanFor($this->project, [
        'approach' => 'hybrid',
        'approach_rationale' => 'Parte estable y parte cambiante.',
        'scope_items' => [
            planScopeItem(['id' => 'e1', 'name' => 'Diseño', 'position' => 1]),
            planScopeItem(['id' => 'b1', 'kind' => 'backlog', 'name' => 'Matricularse', 'position' => 1]),
        ],
    ]);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function criterionPayload(array $overrides = []): array
{
    return array_merge([
        'scope_item_id' => 'e1',
        'description' => 'El diseño de la interfaz cumple WCAG 2.2 AA.',
        'metric' => 'Cero fallos críticos en la auditoría de accesibilidad',
        'verification_method' => 'Auditoría con lector de pantalla antes del cierre',
    ], $overrides);
}

function criteriaOf(Project $project): array
{
    return QualityCriterion::query()->where('project_id', (string) $project->getKey())->get()->all();
}

it('registra un criterio para un elemento de alcance o general al proyecto (FR-022)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('quality.store', $this->project), criterionPayload())
        ->assertRedirect(route('quality.index', $this->project))
        ->assertSessionHas('status');

    $this->actingAs($this->manager)->post(route('quality.store', $this->project), criterionPayload(['scope_item_id' => '', 'description' => 'Cobertura de pruebas de al menos 80 %.']));

    $criteria = criteriaOf($this->project);
    expect($criteria)->toHaveCount(2)
        ->and($criteria[0]->scope_item_id)->toBe('e1')
        ->and($criteria[0]->metric)->toBe('Cero fallos críticos en la auditoría de accesibilidad')
        ->and($criteria[1]->scope_item_id)->toBeNull()
        ->and($criteria[0]->created_by)->toBe((string) $this->manager->getKey());
});

it('muestra cada error de validación junto al campo (QualityCriterion.description, metric, verification_method)', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->from(route('quality.index', $this->project))
        ->post(route('quality.store', $this->project), criterionPayload($overrides))
        ->assertRedirect(route('quality.index', $this->project))
        ->assertSessionHasErrors($field);

    expect(criteriaOf($this->project))->toBe([]);
})->with([
    'descripción vacía' => [['description' => ''], 'description'],
    'descripción de más de 500' => [['description' => str_repeat('a', 501)], 'description'],
    'métrica vacía' => [['metric' => ''], 'metric'],
    'métrica de más de 300' => [['metric' => str_repeat('a', 301)], 'metric'],
    'verificación vacía' => [['verification_method' => ''], 'verification_method'],
    'verificación de más de 300' => [['verification_method' => str_repeat('a', 301)], 'verification_method'],
    'alcance de otro proyecto' => [['scope_item_id' => 'de-otro-proyecto'], 'scope_item_id'],
]);

it('edita y elimina un criterio', function (): void {
    $this->actingAs($this->manager)->post(route('quality.store', $this->project), criterionPayload());
    $criterion = criteriaOf($this->project)[0];

    $this->actingAs($this->manager)
        ->put(route('quality.update', [$this->project, $criterion]), criterionPayload(['scope_item_id' => 'b1', 'metric' => 'Cero defectos abiertos']))
        ->assertRedirect(route('quality.index', $this->project));

    expect($criterion->fresh()->scope_item_id)->toBe('b1')
        ->and($criterion->fresh()->metric)->toBe('Cero defectos abiertos');

    $this->actingAs($this->manager)->delete(route('quality.destroy', [$this->project, $criterion]))->assertRedirect(route('quality.index', $this->project));
    expect(criteriaOf($this->project))->toBe([]);
});

it('muestra a qué elemento aplica cada criterio, con su código o su posición', function (): void {
    QualityCriterion::factory()->forProject($this->project)->create(['scope_item_id' => 'e1', 'description' => 'Criterio de diseño']);
    QualityCriterion::factory()->forProject($this->project)->create(['scope_item_id' => 'b1', 'description' => 'Criterio de historia']);
    QualityCriterion::factory()->forProject($this->project)->create(['scope_item_id' => null, 'description' => 'Criterio general']);

    $this->actingAs($this->manager)
        ->get(route('quality.index', $this->project))
        ->assertOk()
        ->assertSee('1 Diseño')
        ->assertSee('#1 Matricularse')
        ->assertSee('Proyecto en general')
        ->assertSee('Cero defectos críticos abiertos');
});

it('al borrar un elemento de alcance sus criterios pasan a ser generales', function (): void {
    $criterion = QualityCriterion::factory()->forProject($this->project)->create(['scope_item_id' => 'e1']);

    $this->actingAs($this->manager)->delete(route('scope.items.destroy', [$this->project, 'e1']), ['version' => 1]);

    expect($criterion->fresh()->scope_item_id)->toBeNull();
});

it('completa quality_criteria con un criterio y lo reabre al borrar el último (FR-024)', function (): void {
    $this->actingAs($this->manager)->post(route('quality.store', $this->project), criterionPayload());
    expect(planningStatuses($this->project)['quality_criteria'])->toBe('completed');

    $this->actingAs($this->manager)->delete(route('quality.destroy', [$this->project, criteriaOf($this->project)[0]]));
    expect(planningStatuses($this->project)['quality_criteria'])->toBe('pending');
});

it('audita cada cambio con el valor anterior y el nuevo (FR-026)', function (): void {
    $this->actingAs($this->manager)->post(route('quality.store', $this->project), criterionPayload());
    $criterion = criteriaOf($this->project)[0];
    $this->actingAs($this->manager)->put(route('quality.update', [$this->project, $criterion]), criterionPayload(['metric' => 'Cero defectos']));
    $this->actingAs($this->manager)->delete(route('quality.destroy', [$this->project, $criterion]));

    $created = AuditLog::query()->where('action', 'quality_criterion.created')->firstOrFail();
    $updated = AuditLog::query()->where('action', 'quality_criterion.updated')->firstOrFail();
    $deleted = AuditLog::query()->where('action', 'quality_criterion.deleted')->firstOrFail();

    expect($created->before)->toBeNull()
        ->and($created->after['metric'])->toBe('Cero fallos críticos en la auditoría de accesibilidad')
        ->and($updated->before['metric'])->toBe('Cero fallos críticos en la auditoría de accesibilidad')
        ->and($updated->after['metric'])->toBe('Cero defectos')
        ->and($deleted->before['metric'])->toBe('Cero defectos')
        ->and($deleted->after)->toBeNull();
});

it('se puede modificar con las líneas base congeladas y en cualquier fase (FR-023)', function (): void {
    $execution = Project::factory()->managedBy($this->manager)->inPhase(Phase::Execution)->create();
    createPlanFor($execution)->update(['status' => 'frozen', 'baseline_version' => 1]);

    $this->actingAs($this->manager)
        ->post(route('quality.store', $execution), criterionPayload(['scope_item_id' => '']))
        ->assertRedirect(route('quality.index', $execution));

    expect(criteriaOf($execution))->toHaveCount(1);
});

it('abre el diálogo de edición del criterio elegido con sus datos y explica el estado vacío', function (): void {
    $criterion = QualityCriterion::factory()->forProject($this->project)->create(['description' => 'Criterio editable']);

    $this->actingAs($this->manager)
        ->get(route('quality.index', [$this->project, 'criterio' => (string) $criterion->getKey()]))
        ->assertOk()
        ->assertSee('dlg-criterion-edit', false)
        ->assertSee('Criterio editable');

    $empty = planningProject($this->manager);
    $this->actingAs($this->manager)->get(route('quality.index', $empty))->assertOk()->assertSee('Todavía no hay criterios');
});

describe('aislamiento de las rutas de calidad (SC-005)', function (): void {
    it('responde 403 a un gerente ajeno', function (): void {
        $other = User::factory()->manager()->create();

        $this->actingAs($other)->get(route('quality.index', $this->project))->assertForbidden();
        $this->actingAs($other)->post(route('quality.store', $this->project), criterionPayload())->assertForbidden();
    });

    it('responde 404 si el criterio es de otro proyecto', function (): void {
        $foreign = QualityCriterion::factory()->forProject(planningProject($this->manager))->create();

        $this->actingAs($this->manager)->put(route('quality.update', [$this->project, $foreign]), criterionPayload())->assertNotFound();
        $this->actingAs($this->manager)->delete(route('quality.destroy', [$this->project, $foreign]))->assertNotFound();
        expect($foreign->fresh())->not->toBeNull();
    });

    it('deja al Superadmin ver los criterios sin botones y le responde 403 al escribir', function (): void {
        $superadmin = User::factory()->superadmin()->create();
        QualityCriterion::factory()->forProject($this->project)->create(['description' => 'Criterio visible']);

        $this->actingAs($superadmin)
            ->get(route('quality.index', $this->project))
            ->assertOk()
            ->assertSee('Criterio visible')
            ->assertDontSee('data-open-dialog="dlg-criterion-new', false);

        $this->actingAs($superadmin)->post(route('quality.store', $this->project), criterionPayload())->assertForbidden();
    });
});
