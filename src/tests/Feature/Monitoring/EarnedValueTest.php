<?php

use App\Models\AuditLog;
use App\Models\EvmSnapshot;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec008Collections();
    seedProjectCatalogs();
});

it('muestra el resumen y la vista de valor ganado con fecha de corte, semáforos y guardado de corte', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);

    $scope = planScopeItem(['name' => 'ERP contable']);
    $act = planActivity([
        'name' => 'Migración de saldos',
        'start' => Carbon::parse('2026-01-01'),
        'end' => Carbon::parse('2026-01-10'),
        'scope_item_id' => $scope['id'],
    ]);
    frozenBaselinesFor($project, [$scope], [$act], [
        planBudgetLine($act['id'], ['description' => 'Consultoría', 'amount_cents' => 1_000_000]),
    ]);

    $task = createTaskFor($project, ['activity_id' => $act['id'], 'progress' => 50]);
    createWorkLogFor($task, ['worked_on' => '2026-01-04', 'hours' => 40, 'amount_cents' => 500_000]);

    $this->actingAs($manager)
        ->get(route('monitoring.show', $project))
        ->assertOk()
        ->assertSee('Seguimiento y control')
        ->assertSee('Valor ganado');

    $this->actingAs($manager)
        ->get(route('evm.index', ['project' => $project, 'fecha_corte' => '2026-01-05']))
        ->assertOk()
        ->assertSee('US$ 10.000,00')
        ->assertSee('US$ 5.000,00')
        ->assertSee('1.00')
        ->assertSee('En curso')
        ->assertSee('Migración de saldos');

    $this->actingAs($manager)
        ->post(route('evm.store', $project), [
            'cut_off_date' => '2026-01-05',
            'note' => 'Corte semanal en meta.',
        ])
        ->assertRedirect(route('evm.index', ['project' => $project, 'fecha_corte' => '2026-01-05']));

    expect(EvmSnapshot::query()->where('project_id', $project->getProjectId())->count())->toBe(1)
        ->and(monitoringStatuses($project)['earned_value_report'])->toBe('completed')
        ->and(AuditLog::query()->where('action', 'evm_snapshot.created')->exists())->toBeTrue();
});

it('muestra estado vacío informativo cuando el proyecto aún no tiene líneas base congeladas', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);

    $this->actingAs($manager)
        ->get(route('evm.index', $project))
        ->assertOk()
        ->assertSee('líneas base congeladas');
});
