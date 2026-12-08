<?php

use App\Enums\BaselineKind;
use App\Enums\ChangeRequestStatus;
use App\Exceptions\Monitoring\ChangeRequestAlreadyDecided;
use App\Exceptions\Monitoring\PendingChangesExist;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\BaselineService;
use App\Services\ChangeRequestService;
use App\Services\EarnedValueService;
use Illuminate\Support\Carbon;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec008Collections();
});

it('crea solicitudes correlativas, rechaza sin alterar líneas base y aprueba generando versión 2 con impacto en EVM', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $sponsor = createStakeholderFor($project, ['name' => 'María Torres', 'role' => 'Sponsor']);

    $scope = planScopeItem(['name' => 'Módulo de pagos']);
    $act = planActivity([
        'name' => 'Construcción',
        'start' => Carbon::parse('2026-01-01'),
        'end' => Carbon::parse('2026-01-10'),
        'scope_item_id' => $scope['id'],
    ]);
    $line = planBudgetLine($act['id'], ['description' => 'Desarrollo', 'amount_cents' => 1_000_000]);
    frozenBaselinesFor($project, [$scope], [$act], [$line]);

    $service = app(ChangeRequestService::class);

    $cr1 = $service->create($project, [
        'title' => 'Reducir alcance de reportes',
        'description' => 'Propuesta para eliminar exportación secundaria.',
        'justification' => 'Ahorrar esfuerzo en el primer trimestre.',
        'affected_baselines' => ['cost'],
        'impact' => [
            'scope' => 'Elimina reportes secundarios.',
            'schedule' => 'Sin impacto en fechas.',
            'cost' => 'Reduce $2,000.00.',
        ],
        'proposed_changes' => [
            'cost' => [
                'action' => 'update_line',
                'line_id' => $line['id'],
                'amount_cents' => 800_000,
            ],
        ],
    ], $manager);

    expect($cr1->code)->toBe('SC-001')
        ->and($cr1->status)->toBe(ChangeRequestStatus::Pending)
        ->and($service->hasPending($project))->toBeTrue()
        ->and(fn () => $service->declareNoChanges($project, $manager))->toThrow(PendingChangesExist::class);

    // Rechazar SC-001 no modifica las líneas base.
    $rejected = $service->decide($cr1, $sponsor, false, Carbon::parse('2026-01-06'), 'Reportes son obligatorios por auditoría.', null, $manager);

    expect($rejected->status)->toBe(ChangeRequestStatus::Rejected)
        ->and($rejected->resulting_baselines)->toBe([])
        ->and($rejected->decision['approver']['name'])->toBe('María Torres')
        ->and(app(BaselineService::class)->current($project, BaselineKind::Cost)->version)->toBe(1)
        ->and(monitoringStatuses($project)['change_log'])->toBe('completed')
        ->and(fn () => $service->decide($rejected, $sponsor, true, Carbon::parse('2026-01-07'), 'Reintento', null, $manager))
        ->toThrow(ChangeRequestAlreadyDecided::class);

    // Aprobar SC-002 genera línea base de costo v2 y actualiza el BAC en EVM.
    $cr2 = $service->create($project, [
        'title' => 'Ampliar presupuesto de pruebas de carga',
        'description' => 'Añadir partida para entorno de pruebas de estrés.',
        'justification' => 'Requisito regulatorio de concurrencia.',
        'affected_baselines' => ['cost'],
        'impact' => [
            'scope' => 'Sin cambios funcionales.',
            'schedule' => 'Sin cambios de fechas.',
            'cost' => 'Incrementa $5,000.00 en la línea base.',
        ],
        'proposed_changes' => [
            'cost' => [
                'action' => 'add_line',
                'activity_id' => $act['id'],
                'category' => 'services',
                'description' => 'Entorno de pruebas de carga',
                'amount_cents' => 500_000,
            ],
        ],
    ], $manager);

    expect($cr2->code)->toBe('SC-002')
        ->and(monitoringStatuses($project)['change_log'])->toBe('pending');

    $approved = $service->decide($cr2, $sponsor, true, Carbon::parse('2026-01-07'), 'Aprobado en comité de cambios.', null, $manager);

    expect($approved->status)->toBe(ChangeRequestStatus::Approved)
        ->and($approved->resulting_baselines)->toBe(['cost' => 2])
        ->and(app(BaselineService::class)->history($project, BaselineKind::Cost)->pluck('version')->all())->toBe([2, 1])
        ->and(app(EarnedValueService::class)->calculate($project, Carbon::parse('2026-01-10'))->bacCents)->toBe(1_500_000)
        ->and(monitoringStatuses($project)['change_log'])->toBe('completed')
        ->and(AuditLog::query()->where('action', 'change_request.approved')->exists())->toBeTrue();
});

it('permite declarar sin solicitudes de cambio cuando no existen pendientes', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $service = app(ChangeRequestService::class);

    $service->declareNoChanges($project, $manager);

    expect($service->hasNoChangesDeclaration($project))->toBeTrue()
        ->and(monitoringStatuses($project)['change_log'])->toBe('completed');
});
