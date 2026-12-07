<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\RaciAssignment;
use App\Models\TeamMember;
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
            planScopeItem(['id' => 'e2', 'name' => 'Desarrollo', 'position' => 2]),
            planScopeItem(['id' => 'b1', 'kind' => 'backlog', 'name' => 'Matricularse', 'position' => 1]),
        ],
    ]);
    $this->ana = TeamMember::factory()->forProject($this->project)->create(['name' => 'Ana']);
    $this->luis = TeamMember::factory()->forProject($this->project)->create(['name' => 'Luis']);
    $this->a = (string) $this->ana->getKey();
    $this->l = (string) $this->luis->getKey();
});

function raciCells(Project $project): array
{
    return RaciAssignment::query()->where('project_id', (string) $project->getKey())->get()
        ->mapWithKeys(fn (RaciAssignment $assignment): array => [$assignment->scope_item_id.'|'.$assignment->member_id => $assignment->role->value])
        ->all();
}

it('guarda las celdas de la matriz por paquete de trabajo y elemento de backlog (FR-018)', function (): void {
    $this->actingAs($this->manager)
        ->put(route('raci.update', $this->project), ['raci' => [
            'e1' => [$this->a => 'A', $this->l => 'R'],
            'b1' => [$this->a => 'R', $this->l => ''],
        ]])
        ->assertRedirect(route('raci.index', $this->project))
        ->assertSessionHas('status');

    expect(raciCells($this->project))->toBe([
        'e1|'.$this->a => 'A',
        'e1|'.$this->l => 'R',
        'b1|'.$this->a => 'R',
    ]);
});

it('solo guarda las celdas que cambiaron y no audita si nada cambia', function (): void {
    $payload = ['raci' => ['e1' => [$this->a => 'A', $this->l => 'R']]];
    $this->actingAs($this->manager)->put(route('raci.update', $this->project), $payload);
    $first = RaciAssignment::query()->where('member_id', $this->a)->firstOrFail();

    $this->actingAs($this->manager)->put(route('raci.update', $this->project), $payload)
        ->assertRedirect(route('raci.index', $this->project))
        ->assertSessionHas('status', 'La matriz no tenía cambios.');

    expect(AuditLog::query()->where('action', 'raci.saved')->count())->toBe(1)
        ->and(RaciAssignment::query()->where('member_id', $this->a)->firstOrFail()->updated_at->toIso8601String())->toBe($first->updated_at->toIso8601String());

    $this->actingAs($this->manager)->put(route('raci.update', $this->project), ['raci' => ['e1' => [$this->a => 'A', $this->l => 'C']]]);
    expect(raciCells($this->project)['e1|'.$this->l])->toBe('C')
        ->and(AuditLog::query()->where('action', 'raci.saved')->count())->toBe(2);
});

it('quita una celda al dejarla vacía', function (): void {
    $this->actingAs($this->manager)->put(route('raci.update', $this->project), ['raci' => ['e1' => [$this->a => 'A', $this->l => 'R']]]);
    $this->actingAs($this->manager)->put(route('raci.update', $this->project), ['raci' => ['e1' => [$this->a => 'A', $this->l => '']]]);

    expect(raciCells($this->project))->toBe(['e1|'.$this->a => 'A']);
});

it('marca las filas incompletas con su motivo y no cuenta como completa la matriz (FR-018)', function (): void {
    $this->actingAs($this->manager)->put(route('raci.update', $this->project), ['raci' => [
        'e1' => [$this->a => 'A', $this->l => 'A'],
        'e2' => [$this->a => 'R'],
        'b1' => [$this->a => 'A', $this->l => 'R'],
    ]]);

    $this->actingAs($this->manager)
        ->get(route('raci.index', $this->project))
        ->assertOk()
        ->assertSee('1 Diseño')
        ->assertSee('Hay más de una A')
        ->assertSee('Falta quien aprueba (A)')
        ->assertSee('2 filas incompletas');

    expect(planningStatuses($this->project)['raci_matrix'])->toBe('pending');
});

it('completa raci_matrix con todas las filas completas y la reabre si se rompe (FR-024)', function (): void {
    $this->actingAs($this->manager)->put(route('raci.update', $this->project), ['raci' => [
        'e1' => [$this->a => 'A', $this->l => 'R'],
        'e2' => [$this->a => 'R', $this->l => 'A'],
        'b1' => [$this->a => 'A', $this->l => 'R'],
    ]]);
    expect(planningStatuses($this->project)['raci_matrix'])->toBe('completed');

    $this->actingAs($this->manager)->put(route('raci.update', $this->project), ['raci' => ['b1' => [$this->a => 'C']]]);
    expect(planningStatuses($this->project)['raci_matrix'])->toBe('pending');
});

it('al borrar un elemento de alcance se eliminan sus celdas de la matriz', function (): void {
    $this->actingAs($this->manager)->put(route('raci.update', $this->project), ['raci' => ['e1' => [$this->a => 'A', $this->l => 'R'], 'e2' => [$this->a => 'R']]]);

    $this->actingAs($this->manager)->delete(route('scope.items.destroy', [$this->project, 'e1']), ['version' => 1]);

    expect(raciCells($this->project))->toBe(['e2|'.$this->a => 'R']);
});

it('un miembro con baja conserva sus asignaciones pero no recibe nuevas (MemberHasLeft)', function (): void {
    $this->actingAs($this->manager)->put(route('raci.update', $this->project), ['raci' => ['e1' => [$this->a => 'A', $this->l => 'R']]]);
    $this->luis->update(['left_on' => now()->startOfDay()]);

    $this->actingAs($this->manager)
        ->put(route('raci.update', $this->project), ['raci' => ['e1' => [$this->a => 'A', $this->l => 'R'], 'e2' => [$this->l => 'R']]])
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'ya salió'));

    expect(raciCells($this->project))->toBe(['e1|'.$this->a => 'A', 'e1|'.$this->l => 'R']);

    $this->actingAs($this->manager)->get(route('raci.index', $this->project))->assertOk()->assertSee('Baja');
});

it('la vista usa encabezados de fila y de columna y los fija al desplazarse', function (): void {
    $this->actingAs($this->manager)
        ->get(route('raci.index', $this->project))
        ->assertOk()
        ->assertSee('scope="col"', false)
        ->assertSee('scope="row"', false)
        ->assertSee('sticky', false)
        ->assertSee('Ana')
        ->assertSee('Luis');
});

it('sin miembros o sin elementos de alcance explica qué falta', function (): void {
    TeamMember::query()->delete();
    $this->actingAs($this->manager)->get(route('raci.index', $this->project))->assertOk()->assertSee('Registra primero a los miembros del equipo');

    $project = planningProject($this->manager);
    TeamMember::factory()->forProject($project)->create();
    $this->actingAs($this->manager)->get(route('raci.index', $project))->assertOk()->assertSee('Define primero el alcance');
});

it('rechaza letras inválidas y ids desconocidos', function (): void {
    $this->actingAs($this->manager)
        ->put(route('raci.update', $this->project), ['raci' => ['e1' => [$this->a => 'X']]])
        ->assertSessionHasErrors();

    $this->actingAs($this->manager)->put(route('raci.update', $this->project), ['raci' => ['no-existe' => [$this->a => 'A']]])->assertNotFound();
    $this->actingAs($this->manager)->put(route('raci.update', $this->project), ['raci' => ['e1' => ['no-existe' => 'A']]])->assertNotFound();

    expect(raciCells($this->project))->toBe([]);
});

it('se puede modificar con las líneas base congeladas (FR-023)', function (): void {
    $this->project->update(['current_phase' => Phase::Execution->value]);
    $this->plan->update(['status' => 'frozen', 'baseline_version' => 1]);

    $this->actingAs($this->manager)
        ->put(route('raci.update', $this->project), ['raci' => ['e1' => [$this->a => 'A']]])
        ->assertRedirect(route('raci.index', $this->project));

    expect(raciCells($this->project))->toBe(['e1|'.$this->a => 'A']);
});

it('audita cada guardado con las celdas anteriores y las nuevas (FR-026)', function (): void {
    $this->actingAs($this->manager)->put(route('raci.update', $this->project), ['raci' => ['e1' => [$this->a => 'R']]]);
    $this->actingAs($this->manager)->put(route('raci.update', $this->project), ['raci' => ['e1' => [$this->a => 'A']]]);

    $entry = AuditLog::query()->where('action', 'raci.saved')->orderBy('occurred_at', 'desc')->firstOrFail();
    expect($entry->before['cells'])->toBe([['scope_item_id' => 'e1', 'member_id' => $this->a, 'role' => 'R']])
        ->and($entry->after['cells'])->toBe([['scope_item_id' => 'e1', 'member_id' => $this->a, 'role' => 'A']]);
});

describe('aislamiento de las rutas de la matriz RACI (SC-005)', function (): void {
    it('responde 403 a un gerente ajeno', function (): void {
        $other = User::factory()->manager()->create();

        $this->actingAs($other)->get(route('raci.index', $this->project))->assertForbidden();
        $this->actingAs($other)->put(route('raci.update', $this->project), ['raci' => ['e1' => [$this->a => 'A']]])->assertForbidden();
    });

    it('deja al Superadmin ver la matriz sin controles y le responde 403 al escribir', function (): void {
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($superadmin)->get(route('raci.index', $this->project))->assertOk()->assertDontSee('<select', false);
        $this->actingAs($superadmin)->put(route('raci.update', $this->project), ['raci' => ['e1' => [$this->a => 'A']]])->assertForbidden();
    });
});
