<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Services\KpiSettingsService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec010Collections();
});

function validKpiSettingsPayload(array $overrides = []): array
{
    $kpis = [];
    foreach ((array) config('cmi.kpis') as $code => $definition) {
        $kpis[$code] = [
            'target' => $definition['target'],
            'green_threshold' => $definition['green_threshold'],
            'amber_threshold' => $definition['amber_threshold'],
        ];
    }

    foreach ($overrides as $code => $values) {
        $kpis[$code] = array_merge($kpis[$code] ?? [], $values);
    }

    return [
        'kpis' => $kpis,
        'operational' => [
            'phase_days_warning' => 15,
            'phase_days_critical' => 30,
            'schedule_warning_days' => 7,
        ],
    ];
}

it('permite al Superadmin ver y actualizar metas y umbrales de los 13 KPIs', function (): void {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)
        ->get(route('cmi-settings.index'))
        ->assertOk()
        ->assertSee('Metas y umbrales del CMI')
        ->assertSee('Índice de desempeño de costo (CPI)')
        ->assertSee('Rotación del equipo');

    $payload = validKpiSettingsPayload([
        'cpi' => ['target' => 1.02, 'green_threshold' => 0.98, 'amber_threshold' => 0.90],
        'team_rotation' => ['target' => 4.0, 'green_threshold' => 8.0, 'amber_threshold' => 16.0],
    ]);

    $this->actingAs($superadmin)
        ->put(route('cmi-settings.update'), $payload)
        ->assertRedirect(route('cmi-settings.index'))
        ->assertSessionHas('status');

    $service = app(KpiSettingsService::class);
    expect($service->forCode('cpi')->green_threshold)->toBe(0.98)
        ->and($service->forCode('team_rotation')->amber_threshold)->toBe(16.0)
        ->and(AuditLog::query()->where('action', 'kpi_settings.updated')->exists())->toBeTrue();
});

it('rechaza umbrales invertidos según la dirección de cada indicador y umbrales operativos incoherentes', function (): void {
    $superadmin = User::factory()->superadmin()->create();

    $payload = validKpiSettingsPayload([
        'cpi' => ['target' => 1.0, 'green_threshold' => 0.80, 'amber_threshold' => 0.90],
        'team_rotation' => ['target' => 5.0, 'green_threshold' => 25.0, 'amber_threshold' => 15.0],
    ]);
    $payload['operational']['phase_days_warning'] = 35;
    $payload['operational']['phase_days_critical'] = 20;

    $this->actingAs($superadmin)
        ->put(route('cmi-settings.update'), $payload)
        ->assertSessionHasErrors([
            'kpis.cpi.green_threshold',
            'kpis.team_rotation.green_threshold',
            'operational.phase_days_warning',
        ]);
});

it('permite al Superadmin restablecer los umbrales predeterminados', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $payload = validKpiSettingsPayload([
        'cpi' => ['target' => 1.02, 'green_threshold' => 0.99, 'amber_threshold' => 0.91],
    ]);

    $this->actingAs($superadmin)->put(route('cmi-settings.update'), $payload);

    $this->actingAs($superadmin)
        ->post(route('cmi-settings.reset'), ['code' => 'cpi'])
        ->assertRedirect(route('cmi-settings.index'));

    expect(app(KpiSettingsService::class)->forCode('cpi')->green_threshold)->toBe(0.95);
});

it('bloquea con 403 al Administrador en toda la configuración de metas y umbrales', function (): void {
    $manager = User::factory()->manager()->create();

    $this->actingAs($manager)->get(route('cmi-settings.index'))->assertForbidden();
    $this->actingAs($manager)->put(route('cmi-settings.update'), validKpiSettingsPayload())->assertForbidden();
    $this->actingAs($manager)->post(route('cmi-settings.reset'))->assertForbidden();
});
