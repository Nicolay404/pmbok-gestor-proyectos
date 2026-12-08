<?php

use App\Enums\RiskStatus;
use App\Models\Risk;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec008Collections();
    seedProjectCatalogs();
});

it('permite consultar riesgos heredados, actualizar estado con disparadores y registrar materialización', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $risk = Risk::factory()->forProject($project)->create([
        'description' => 'Indisponibilidad del proveedor de pasarela',
        'probability' => 3,
        'impact' => 4,
        'severity' => 12,
    ]);

    $this->actingAs($manager)
        ->get(route('risk-tracking.index', $project))
        ->assertOk()
        ->assertSee('Indisponibilidad del proveedor de pasarela')
        ->assertSee('Identificado');

    $this->actingAs($manager)
        ->post(route('risk-tracking.store', [$project, $risk]), [
            'status' => RiskStatus::Materialized->value,
            'triggers' => 'Caída superior a 4 horas en ambiente de certificación.',
            'materialized_on' => '2026-02-14',
            'materialization_notes' => 'Se conmutó al entorno de contingencia.',
            'note' => 'Riesgo materializado y contenido.',
            'probability' => 5,
            'impact' => 4,
        ])
        ->assertRedirect(route('risk-tracking.index', $project));

    $fresh = $risk->fresh();
    expect($fresh->trackingStatus())->toBe(RiskStatus::Materialized)
        ->and($fresh->severity)->toBe(20)
        ->and($fresh->followupHistory())->toHaveCount(1);

    $this->actingAs($manager)
        ->get(route('risk-tracking.index', $project))
        ->assertOk()
        ->assertSee('Materializado')
        ->assertSee('Se conmutó al entorno de contingencia.');
});

it('exige fecha y notas de materialización cuando el estado es materializado', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $risk = Risk::factory()->forProject($project)->create();

    $this->actingAs($manager)
        ->post(route('risk-tracking.store', [$project, $risk]), [
            'status' => RiskStatus::Materialized->value,
            'note' => 'Sin fecha ni notas.',
        ])
        ->assertSessionHasErrors(['materialized_on', 'materialization_notes']);
});
