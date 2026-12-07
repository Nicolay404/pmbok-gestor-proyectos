<?php

use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = planningProject($this->manager);
    $start = $this->project->planned_start->copy();

    $diseno = planActivity(['id' => 'a', 'name' => 'Diseño', 'start' => $start->copy()->addDays(1), 'end' => $start->copy()->addDays(10), 'order' => 1, 'scope_item_id' => 'e1']);
    $desarrollo = planActivity(['id' => 'b', 'name' => 'Desarrollo', 'start' => $start->copy()->addDays(11), 'end' => $start->copy()->addDays(30), 'predecessor_ids' => ['a'], 'order' => 2, 'scope_item_id' => 'e1']);
    $hito = planActivity(['id' => 'h', 'name' => 'Entrega del MVP', 'is_milestone' => true, 'start' => $start->copy()->addDays(30), 'end' => $start->copy()->addDays(30), 'predecessor_ids' => ['b'], 'order' => 3]);

    $this->plan = createPlanFor($this->project, [
        'approach' => 'predictive',
        'approach_rationale' => 'Alcance estable.',
        'scope_items' => [planScopeItem(['id' => 'e1', 'name' => 'Plataforma web'])],
        'activities' => [$diseno, $desarrollo, $hito],
    ]);
    $this->start = $start;
});

it('muestra en el Gantt y en la tabla los mismos nombres, fechas, hitos y avisos (FR-009)', function (): void {
    $gantt = $this->actingAs($this->manager)->get(route('schedule.index', [$this->project, 'vista' => 'gantt']))->assertOk();
    $tabla = $this->actingAs($this->manager)->get(route('schedule.index', [$this->project, 'vista' => 'tabla']))->assertOk();

    foreach ([$gantt, $tabla] as $response) {
        $response->assertSee('Diseño')
            ->assertSee('Desarrollo')
            ->assertSee('Entrega del MVP')
            ->assertSee($this->start->copy()->addDays(1)->format('d/m/Y'))
            ->assertSee($this->start->copy()->addDays(30)->format('d/m/Y'))
            ->assertSee('Hito')
            ->assertSee('no tiene elemento de alcance asociado');
    }
});

it('la tabla trae las predecesoras como texto y el Gantt solo las dibuja como adorno', function (): void {
    $tabla = $this->actingAs($this->manager)->get(route('schedule.index', [$this->project, 'vista' => 'tabla']))->assertOk();
    $tabla->assertSee('Predecesoras');
    expect($tabla->getContent())->toContain('Diseño');

    $gantt = $this->actingAs($this->manager)->get(route('schedule.index', [$this->project, 'vista' => 'gantt']))->assertOk();
    $html = $gantt->getContent();

    expect($html)->toContain('aria-hidden="true"')
        ->and($html)->toContain('<svg')
        ->and($html)->toContain('Depende de');
});

it('presenta el hito como hito y no como barra', function (): void {
    $gantt = $this->actingAs($this->manager)->get(route('schedule.index', [$this->project, 'vista' => 'gantt']))->assertOk();

    $gantt->assertSee('data-milestone', false)
        ->assertSee('Hito');
});

it('marca la vista activa con aria-current y por defecto muestra el Gantt', function (): void {
    $this->actingAs($this->manager)
        ->get(route('schedule.index', $this->project))
        ->assertOk()
        ->assertSee('data-view="gantt"', false)
        ->assertSee('aria-current="page"', false);

    $this->actingAs($this->manager)
        ->get(route('schedule.index', [$this->project, 'vista' => 'tabla']))
        ->assertOk()
        ->assertSee('data-view="tabla"', false);
});

it('no repite ids en el HTML generado', function (string $view): void {
    $html = $this->actingAs($this->manager)->get(route('schedule.index', [$this->project, 'vista' => $view]))->assertOk()->getContent();

    preg_match_all('/\sid="([^"]+)"/', (string) $html, $matches);

    expect(array_diff_assoc($matches[1], array_unique($matches[1])))->toBe([]);
})->with(['gantt', 'tabla']);

it('abre el diálogo de edición de la actividad elegida con sus datos', function (): void {
    $this->actingAs($this->manager)
        ->get(route('schedule.index', [$this->project, 'actividad' => 'b']))
        ->assertOk()
        ->assertSee('dlg-activity-edit', false)
        ->assertSee('value="Desarrollo"', false);
});

it('genera el Gantt y la tabla de 200 actividades en menos de 2 segundos (SC-004)', function (string $view): void {
    $start = $this->project->planned_start->copy();
    $rows = [];
    for ($i = 1; $i <= 200; $i++) {
        $rows[] = planActivity([
            'id' => "act-{$i}",
            'name' => "Actividad {$i}",
            'start' => $start->copy()->addDays($i),
            'end' => $start->copy()->addDays($i + 5),
            'predecessor_ids' => $i > 1 ? ['act-'.($i - 1)] : [],
            'order' => $i,
        ]);
    }
    $this->plan->update(['activities' => $rows]);

    $began = hrtime(true);
    $response = $this->actingAs($this->manager)->get(route('schedule.index', [$this->project, 'vista' => $view]));
    $seconds = (hrtime(true) - $began) / 1e9;

    $response->assertOk()->assertSee('Actividad 200');
    expect($seconds)->toBeLessThan(2.0);
})->with(['gantt', 'tabla']);
