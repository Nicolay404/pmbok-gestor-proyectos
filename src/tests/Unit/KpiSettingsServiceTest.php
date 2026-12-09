<?php

use App\Enums\HealthStatus;
use App\Models\AuditLog;
use App\Models\KpiSetting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\KpiSettingsService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec010Collections();
});

it('expone los 13 KPIs y los umbrales operativos con valores de fábrica cuando MongoDB está vacío', function (): void {
    $service = new KpiSettingsService(new AuditLogger);

    $all = $service->all();
    $operational = $service->operationalThresholds();

    expect($all)->toHaveCount(13)
        ->and($all['cpi']->target)->toBe(1.0)
        ->and($all['cpi']->green_threshold)->toBe(0.95)
        ->and($all['cpi']->amber_threshold)->toBe(0.85)
        ->and($all['team_rotation']->green_threshold)->toBe(10.0)
        ->and($all['team_rotation']->amber_threshold)->toBe(20.0)
        ->and($operational)->toBe([
            'phase_days_warning' => 15,
            'phase_days_critical' => 30,
            'schedule_warning_days' => 7,
        ]);
});

it('evalúa semáforos en dirección mayor es mejor y menor es mejor respetando bordes exactos y nulos', function (): void {
    $service = new KpiSettingsService(new AuditLogger);

    // Mayor o igual es mejor: CPI (verde >= 0.95, ámbar >= 0.85)
    expect($service->evaluate('cpi', null))->toBeNull()
        ->and($service->evaluate('cpi', 1.05))->toBe(HealthStatus::Green)
        ->and($service->evaluate('cpi', 0.95))->toBe(HealthStatus::Green)
        ->and($service->evaluate('cpi', 0.9499))->toBe(HealthStatus::Amber)
        ->and($service->evaluate('cpi', 0.85))->toBe(HealthStatus::Amber)
        ->and($service->evaluate('cpi', 0.8499))->toBe(HealthStatus::Red);

    // Menor o igual es mejor: team_rotation (verde <= 10.0, ámbar <= 20.0)
    expect($service->evaluate('team_rotation', null))->toBeNull()
        ->and($service->evaluate('team_rotation', 5.0))->toBe(HealthStatus::Green)
        ->and($service->evaluate('team_rotation', 10.0))->toBe(HealthStatus::Green)
        ->and($service->evaluate('team_rotation', 10.01))->toBe(HealthStatus::Amber)
        ->and($service->evaluate('team_rotation', 20.0))->toBe(HealthStatus::Amber)
        ->and($service->evaluate('team_rotation', 20.01))->toBe(HealthStatus::Red);
});

it('actualiza metas y umbrales con auditoría y recalcula semáforos de inmediato', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $service = new KpiSettingsService(new AuditLogger);

    expect($service->evaluate('cpi', 0.96))->toBe(HealthStatus::Green);

    $service->updateAll(
        kpis: [
            'cpi' => ['target' => 1.02, 'green_threshold' => 0.98, 'amber_threshold' => 0.90],
        ],
        operational: [
            'phase_days_warning' => 10,
            'phase_days_critical' => 25,
            'schedule_warning_days' => 5,
        ],
        actor: $superadmin,
    );

    expect($service->evaluate('cpi', 0.96))->toBe(HealthStatus::Amber)
        ->and($service->forCode('cpi')->target)->toBe(1.02)
        ->and($service->operationalThresholds())->toBe([
            'phase_days_warning' => 10,
            'phase_days_critical' => 25,
            'schedule_warning_days' => 5,
        ]);

    $audit = AuditLog::query()->where('action', 'kpi_settings.updated')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->actor_id)->toBe((string) $superadmin->getKey());
});

it('restaura un KPI individual o todo el catálogo a valores predeterminados con auditoría', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $service = new KpiSettingsService(new AuditLogger);

    $service->updateAll(
        kpis: [
            'cpi' => ['target' => 1.05, 'green_threshold' => 0.99, 'amber_threshold' => 0.92],
            'spi' => ['target' => 1.05, 'green_threshold' => 0.99, 'amber_threshold' => 0.92],
        ],
        operational: [
            'phase_days_warning' => 12,
            'phase_days_critical' => 24,
            'schedule_warning_days' => 4,
        ],
        actor: $superadmin,
    );

    $service->resetDefaults('cpi', $superadmin);
    expect($service->forCode('cpi')->green_threshold)->toBe(0.95)
        ->and($service->forCode('spi')->green_threshold)->toBe(0.99);

    $service->resetDefaults(null, $superadmin);
    expect(KpiSetting::query()->count())->toBe(0)
        ->and($service->forCode('spi')->green_threshold)->toBe(0.95)
        ->and($service->operationalThresholds()['phase_days_warning'])->toBe(15);

    expect(AuditLog::query()->where('action', 'kpi_settings.reset')->count())->toBe(2);
});

it('lanza excepción al consultar un código de KPI inexistente', function (): void {
    $service = new KpiSettingsService(new AuditLogger);

    expect(fn () => $service->forCode('inexistente'))->toThrow(InvalidArgumentException::class);
});
