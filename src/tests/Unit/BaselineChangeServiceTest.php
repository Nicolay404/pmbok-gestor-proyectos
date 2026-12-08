<?php

use App\Enums\BaselineKind;
use App\Enums\ChangeRequestStatus;
use App\Enums\RiskStatus;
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

    // 1. Alcance: añade elemento EDT, actualiza elemento y actualiza declaración.
    $scopeV2 = $baselines->applyApprovedChange($project, BaselineKind::Scope, [
        'action' => 'add_item',
        'kind' => 'wbs',
        'name' => 'Reportes regulatorios',
        'description' => 'Exportación fiscal solicitada por finanzas.',
        'source_meta' => ['code' => 'SC-001', 'title' => 'Ampliar alcance', 'decided_on' => '2026-01-06'],
    ], 'cr-1', $manager);

    $scopeV3 = $baselines->applyApprovedChange($project, BaselineKind::Scope, [
        'action' => 'update_item',
        'item_id' => $scope['id'],
        'name' => 'Núcleo web ampliado',
        'description' => 'Incluye autenticación federada.',
    ], 'cr-2', $manager);

    $scopeV4 = $baselines->applyApprovedChange($project, BaselineKind::Scope, [
        'action' => 'update_statement',
        'included' => 'Núcleo web y reportes regulatorios.',
        'excluded' => 'Aplicación móvil nativa.',
    ], 'cr-3', $manager);

    expect($scopeV2->version)->toBe(2)
        ->and($scopeV2->source['type'])->toBe('change_request')
        ->and($scopeV2->source['change_request_id'])->toBe('cr-1')
        ->and($scopeV2->snapshot['items'])->toHaveCount(2)
        ->and($scopeV3->version)->toBe(3)
        ->and($scopeV4->version)->toBe(4)
        ->and($scopeV4->snapshot['scope_statement']['included'])->toBe('Núcleo web y reportes regulatorios.')
        ->and($baselines->history($project, BaselineKind::Scope)->pluck('version')->all())->toBe([4, 3, 2, 1])
        ->and($baselines->history($project, BaselineKind::Scope)->last()->snapshot['items'])->toHaveCount(1);

    // 2. Cronograma: reprograma actividad y añade nueva actividad hito.
    $scheduleV2 = $baselines->applyApprovedChange($project, BaselineKind::Schedule, [
        'action' => 'update_activity',
        'activity_id' => $act['id'],
        'start' => '2026-01-01',
        'end' => '2026-01-20',
    ], 'cr-1', $manager);

    $scheduleV3 = $baselines->applyApprovedChange($project, BaselineKind::Schedule, [
        'action' => 'add_activity',
        'name' => 'Hito auditoría',
        'is_milestone' => true,
        'start' => '2026-01-21',
        'end' => '2026-01-21',
        'scope_item_id' => $scope['id'],
        'predecessor_ids' => [$act['id']],
    ], 'cr-4', $manager);

    expect($scheduleV2->version)->toBe(2)
        ->and($scheduleV3->version)->toBe(3)
        ->and($baselines->history($project, BaselineKind::Schedule)->pluck('version')->all())->toBe([3, 2, 1]);

    // 3. Costo: actualiza monto de partida y añade una nueva partida.
    $costV2 = $baselines->applyApprovedChange($project, BaselineKind::Cost, [
        'action' => 'update_line',
        'line_id' => $line['id'],
        'amount_cents' => 800_000,
    ], 'cr-1', $manager);

    $costV3 = $baselines->applyApprovedChange($project, BaselineKind::Cost, [
        'action' => 'add_line',
        'activity_id' => $act['id'],
        'category' => 'services',
        'description' => 'Auditoría externa',
        'amount_cents' => 200_000,
    ], 'cr-5', $manager);

    expect($costV2->version)->toBe(2)
        ->and($costV2->snapshot['total_cents'])->toBe(800_000)
        ->and($costV3->version)->toBe(3)
        ->and($costV3->snapshot['total_cents'])->toBe(1_000_000)
        ->and($baselines->history($project, BaselineKind::Cost)->last()->snapshot['total_cents'])->toBe(500_000)
        ->and(AuditLog::query()->where('action', 'baseline.version_created')->count())->toBe(7);

    $freshPlan = ProjectPlan::query()->where('project_id', $project->getProjectId())->first();
    expect($freshPlan->isFrozen())->toBeTrue()
        ->and($freshPlan->baseline_version)->toBe(4)
        ->and($freshPlan->budget_lines[0]['amount_cents'])->toBe(800_000);
});

it('rechaza propuestas inválidas en alcance, cronograma, costo o sin congelar', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $baselines = app(BaselineService::class);

    expect(fn () => $baselines->applyApprovedChange($project, BaselineKind::Cost, ['action' => 'add_line'], 'cr-1', $manager))
        ->toThrow(BaselineNotFrozen::class);

    $scope = planScopeItem();
    $act = planActivity(['start' => Carbon::parse('2026-01-01'), 'end' => Carbon::parse('2026-01-10'), 'scope_item_id' => $scope['id']]);
    $line = planBudgetLine($act['id']);
    frozenBaselinesFor($project, [$scope], [$act], [$line]);

    $invalidCases = [
        [BaselineKind::Scope, ['action' => 'unknown']],
        [BaselineKind::Scope, ['action' => 'add_item', 'kind' => 'backlog', 'name' => 'Historia']],
        [BaselineKind::Scope, ['action' => 'add_item', 'kind' => 'wbs', 'name' => '']],
        [BaselineKind::Scope, ['action' => 'update_item', 'item_id' => 'missing', 'name' => 'X']],
        [BaselineKind::Scope, ['action' => 'update_item', 'item_id' => $scope['id'], 'name' => '']],
        [BaselineKind::Scope, ['action' => 'update_statement', 'included' => '']],
        [BaselineKind::Schedule, ['action' => 'unknown']],
        [BaselineKind::Schedule, ['action' => 'add_activity', 'name' => '', 'start' => '2026-01-01']],
        [BaselineKind::Schedule, ['action' => 'add_activity', 'name' => 'Nueva', 'start' => '2026-01-01', 'scope_item_id' => 'missing']],
        [BaselineKind::Schedule, ['action' => 'update_activity', 'activity_id' => 'missing']],
        [BaselineKind::Schedule, ['action' => 'update_activity', 'activity_id' => $act['id'], 'start' => '2026-01-15', 'end' => '2026-01-10']],
        [BaselineKind::Cost, ['action' => 'unknown']],
        [BaselineKind::Cost, ['action' => 'add_line', 'activity_id' => 'missing', 'category' => 'services', 'description' => 'X', 'amount_cents' => 100]],
        [BaselineKind::Cost, ['action' => 'add_line', 'activity_id' => $act['id'], 'category' => 'services', 'description' => '', 'amount_cents' => 0]],
        [BaselineKind::Cost, ['action' => 'update_line', 'line_id' => 'missing', 'amount_cents' => 100]],
        [BaselineKind::Cost, ['action' => 'update_line', 'line_id' => $line['id'], 'amount_cents' => 0]],
        [BaselineKind::Cost, ['action' => 'update_line', 'line_id' => $line['id'], 'category' => 'invalid', 'amount_cents' => 100]],
    ];

    foreach ($invalidCases as [$kind, $payload]) {
        expect(fn () => $baselines->applyApprovedChange($project, $kind, $payload, 'cr-err', $manager))
            ->toThrow(InvalidChangeProposal::class);
    }
});

it('expone etiquetas, estilos e iconos consistentes en los enums de seguimiento', function (): void {
    foreach (ChangeRequestStatus::cases() as $status) {
        expect($status->label())->not->toBeEmpty()
            ->and($status->badgeClasses())->not->toBeEmpty()
            ->and($status->icon())->not->toBeEmpty()
            ->and($status->isFinal())->toBe($status !== ChangeRequestStatus::Pending);
    }

    foreach (RiskStatus::cases() as $status) {
        expect($status->label())->not->toBeEmpty()
            ->and($status->badgeClasses())->not->toBeEmpty()
            ->and($status->icon())->not->toBeEmpty();
    }
});
