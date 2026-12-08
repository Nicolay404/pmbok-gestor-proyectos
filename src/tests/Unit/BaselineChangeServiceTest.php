<?php

use App\Enums\BaselineKind;
use App\Exceptions\Monitoring\BaselineNotFrozen;
use App\Exceptions\Monitoring\InvalidChangeProposal;
use App\Models\AuditLog;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\BaselineService;
use Illuminate\Support\Carbon;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec008Collections();
});

it('crea versión 2 de costo, cronograma y alcance conservando intacta la versión 1', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);

    $scope = planScopeItem(['name' => 'Núcleo web']);
    $act = planActivity([
        'name' => 'Desarrollo base',
        'start' => Carbon::parse('2026-01-01'),
        'end' => Carbon::parse('2026-01-10'),
        'scope_item_id' => $scope['id'],
    ]);
    $line = planBudgetLine($act['id'], ['description' => 'Equipo', 'amount_cents' => 500_000]);

    frozenBaselinesFor($project, [$scope], [$act], [$line]);

    $baselines = app(BaselineService::class);

    // 1. Alcance: añade elemento EDT.
    $scopeV2 = $baselines->applyApprovedChange($project, BaselineKind::Scope, [
        'action' => 'add_item',
        'kind' => 'wbs',
        'name' => 'Reportes regulatorios',
        'description' => 'Exportación fiscal solicitada por finanzas.',
        'source_meta' => ['code' => 'SC-001', 'title' => 'Ampliar alcance', 'decided_on' => '2026-01-06'],
    ], 'cr-1', $manager);

    expect($scopeV2->version)->toBe(2)
        ->and($scopeV2->source['type'])->toBe('change_request')
        ->and($scopeV2->source['change_request_id'])->toBe('cr-1')
        ->and($scopeV2->snapshot['items'])->toHaveCount(2)
        ->and($baselines->history($project, BaselineKind::Scope)->pluck('version')->all())->toBe([2, 1])
        ->and($baselines->history($project, BaselineKind::Scope)->last()->snapshot['items'])->toHaveCount(1);

    // 2. Cronograma: reprograma actividad.
    $scheduleV2 = $baselines->applyApprovedChange($project, BaselineKind::Schedule, [
        'action' => 'update_activity',
        'activity_id' => $act['id'],
        'start' => '2026-01-01',
        'end' => '2026-01-20',
    ], 'cr-1', $manager);

    expect($scheduleV2->version)->toBe(2)
        ->and($baselines->history($project, BaselineKind::Schedule)->pluck('version')->all())->toBe([2, 1]);

    // 3. Costo: actualiza monto de partida.
    $costV2 = $baselines->applyApprovedChange($project, BaselineKind::Cost, [
        'action' => 'update_line',
        'line_id' => $line['id'],
        'amount_cents' => 800_000,
    ], 'cr-1', $manager);

    expect($costV2->version)->toBe(2)
        ->and($costV2->snapshot['total_cents'])->toBe(800_000)
        ->and($baselines->history($project, BaselineKind::Cost)->last()->snapshot['total_cents'])->toBe(500_000)
        ->and(AuditLog::query()->where('action', 'baseline.version_created')->count())->toBe(3);

    $freshPlan = ProjectPlan::query()->where('project_id', $project->getProjectId())->first();
    expect($freshPlan->isFrozen())->toBeTrue()
        ->and($freshPlan->baseline_version)->toBe(2)
        ->and($freshPlan->budget_lines[0]['amount_cents'])->toBe(800_000);
});

it('rechaza aplicar cambios cuando el plan no está congelado o la propuesta rompe reglas del cronograma', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $baselines = app(BaselineService::class);

    expect(fn () => $baselines->applyApprovedChange($project, BaselineKind::Cost, ['action' => 'add_line'], 'cr-1', $manager))
        ->toThrow(BaselineNotFrozen::class);

    $scope = planScopeItem();
    $act = planActivity(['start' => Carbon::parse('2026-01-01'), 'end' => Carbon::parse('2026-01-10'), 'scope_item_id' => $scope['id']]);
    frozenBaselinesFor($project, [$scope], [$act], [planBudgetLine($act['id'])]);

    expect(fn () => $baselines->applyApprovedChange($project, BaselineKind::Schedule, [
        'action' => 'update_activity',
        'activity_id' => $act['id'],
        'start' => '2026-01-15',
        'end' => '2026-01-10',
    ], 'cr-2', $manager))->toThrow(InvalidChangeProposal::class);
});
