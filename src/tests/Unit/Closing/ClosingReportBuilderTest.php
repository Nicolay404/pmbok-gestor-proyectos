<?php

use App\Models\QualityCriterion;
use App\Models\Task;
use App\Models\User;
use App\Services\Closing\ClosingReportBuilder;
use App\Services\DeliveryService;
use Illuminate\Support\Carbon;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = closingProject($this->manager);
    $this->member = createMemberFor($this->project);
    $this->client = createStakeholderFor($this->project, ['name' => 'María Torres']);

    $this->scope = planScopeItem(['name' => 'Módulo contable']);
    $this->actA = planActivity(['name' => 'Diseño', 'start' => Carbon::parse('2026-01-01'), 'end' => Carbon::parse('2026-01-10'), 'scope_item_id' => $this->scope['id'], 'order' => 1]);
    $this->actB = planActivity(['name' => 'Pruebas', 'start' => Carbon::parse('2026-01-11'), 'end' => Carbon::parse('2026-01-20'), 'scope_item_id' => $this->scope['id'], 'predecessor_ids' => [$this->actA['id']], 'order' => 2]);

    frozenBaselinesFor($this->project, [$this->scope], [$this->actA, $this->actB], [
        planBudgetLine($this->actA['id'], ['amount_cents' => 1_000_000]),
        planBudgetLine($this->actB['id'], ['amount_cents' => 1_000_000]),
    ]);

    $assignee = ['type' => 'team_member', 'id' => (string) $this->member->getKey(), 'name' => $this->member->name];
    $this->taskA = createTaskFor($this->project, ['activity_id' => $this->actA['id'], 'status' => 'done', 'progress' => 100, 'assignee' => $assignee, 'actual_start' => Carbon::parse('2026-01-01'), 'actual_end' => Carbon::parse('2026-01-10')]);
    $this->taskB = createTaskFor($this->project, ['activity_id' => $this->actB['id'], 'status' => 'done', 'progress' => 100, 'assignee' => $assignee, 'actual_start' => Carbon::parse('2026-01-11'), 'actual_end' => Carbon::parse('2026-01-25')]);
    createWorkLogFor($this->taskA, ['worked_on' => '2026-01-08', 'hours' => 50, 'amount_cents' => 1_250_000]);
    createWorkLogFor($this->taskB, ['worked_on' => '2026-01-20', 'hours' => 50, 'amount_cents' => 1_250_000]);
});

function closingFigures(object $test, string $on = '2026-02-01'): array
{
    return app(ClosingReportBuilder::class)->build($test->project, Carbon::parse($on));
}

function closingAccept(object $test): void
{
    $service = app(DeliveryService::class);
    $service->present($test->project, $test->scope['id'], $test->manager);
    $service->decide($test->project, $test->scope['id'], 'accepted', (string) $test->client->getKey(), Carbon::parse('2026-01-26'), null, $test->manager);
}

it('compara costo y cronograma con la línea base con cifras exactas', function (): void {
    closingAccept($this);

    $figures = closingFigures($this);

    expect($figures['cost'])->toMatchArray(['bac_cents' => 2_000_000, 'ac_cents' => 2_500_000, 'eac_cents' => 2_500_000, 'cpi' => 0.8, 'status' => 'red'])
        ->and($figures['schedule'])->toMatchArray([
            'planned_start' => '2026-01-01', 'planned_end' => '2026-01-20', 'actual_end' => '2026-01-25',
            'planned_days' => 20, 'actual_days' => 25, 'variance_days' => 5, 'status' => 'red',
        ])
        ->and($figures['evm'])->toMatchArray(['pv_cents' => 2_000_000, 'ev_cents' => 2_000_000, 'cv_cents' => -500_000, 'sv_cents' => 0, 'etc_cents' => 0, 'vac_cents' => -500_000])
        ->and($figures['baseline_versions'])->toBe(['scope' => 1, 'schedule' => 1, 'cost' => 1]);
});

it('marca verde el cronograma terminado a tiempo y el costo dentro del presupuesto', function (): void {
    closingAccept($this);
    Task::query()->where('project_id', $this->project->getProjectId())->update(['actual_end' => Carbon::parse('2026-01-19')]);

    $figures = closingFigures($this);

    expect($figures['schedule']['variance_days'])->toBe(-1)
        ->and($figures['schedule']['status'])->toBe('green');
});

it('informa el alcance con entregas aceptadas y los rechazos del historial', function (): void {
    $service = app(DeliveryService::class);
    $service->present($this->project, $this->scope['id'], $this->manager);
    $service->decide($this->project, $this->scope['id'], 'rejected', (string) $this->client->getKey(), Carbon::parse('2026-01-26'), 'Falta documentación', $this->manager);
    Task::query()->where('project_id', $this->project->getProjectId())->update(['status' => 'done', 'progress' => 100]);
    closingAccept($this);

    expect(closingFigures($this)['scope'])->toBe(['planned' => 1, 'accepted' => 1, 'rejected_events' => 1, 'status' => 'green']);
});

it('marca rojo el alcance si queda una entrega sin aceptar', function (): void {
    expect(closingFigures($this)['scope'])->toBe(['planned' => 1, 'accepted' => 0, 'rejected_events' => 0, 'status' => 'red']);
});

it('informa la calidad con criterios, incidentes abiertos y resueltos', function (): void {
    QualityCriterion::factory()->forProject($this->project)->create(['scope_item_id' => $this->scope['id']]);
    QualityCriterion::factory()->forProject($this->project)->create();
    createIncidentFor($this->project);
    createIncidentFor($this->project, ['status' => 'resolved', 'resolution' => 'Corregido', 'resolved_on' => now()->startOfDay()]);

    expect(closingFigures($this)['quality'])->toBe(['criteria' => 2, 'incidents_open' => 1, 'incidents_resolved' => 1, 'status' => 'amber']);
});

it('marca verde la calidad sin incidentes abiertos y "Sin datos" sin criterios', function (): void {
    QualityCriterion::factory()->forProject($this->project)->create();
    expect(closingFigures($this)['quality']['status'])->toBe('green');

    QualityCriterion::query()->where('project_id', $this->project->getProjectId())->delete();
    expect(closingFigures($this)['quality']['status'])->toBeNull();
});

it('muestra "Sin datos" cuando falta la fecha real de fin o las líneas base', function (): void {
    Task::query()->where('project_id', $this->project->getProjectId())->update(['actual_end' => null]);

    expect(closingFigures($this)['schedule'])->toMatchArray(['actual_end' => null, 'variance_days' => null, 'status' => null]);

    $bare = closingProject($this->manager);
    $figures = app(ClosingReportBuilder::class)->build($bare, Carbon::parse('2026-02-01'));

    expect($figures['cost'])->toMatchArray(['bac_cents' => null, 'ac_cents' => null, 'cpi' => null, 'status' => null])
        ->and($figures['schedule'])->toMatchArray(['planned_end' => null, 'status' => null])
        ->and($figures['evm'])->toBe(['pv_cents' => null, 'ev_cents' => null, 'cv_cents' => null, 'sv_cents' => null, 'etc_cents' => null, 'vac_cents' => null])
        ->and($figures['scope'])->toBe(['planned' => 0, 'accepted' => 0, 'rejected_events' => 0, 'status' => null])
        ->and($figures['baseline_versions'])->toBe(['scope' => null, 'schedule' => null, 'cost' => null]);
});
