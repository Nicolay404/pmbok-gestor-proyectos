<?php

use App\Models\DeliveryItem;
use App\Models\IncidentDeclaration;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

function runIncidentIndexMigration(): void
{
    $migration = require database_path('migrations/2026_12_11_000001_create_spec007_incident_indexes.php');
    $migration->up();
}

it('crea los índices de incidents, incident_declarations y delivery_items y es idempotente (data-model.md)', function (): void {
    $this->cleanSpec007Collections();

    runIncidentIndexMigration();
    runIncidentIndexMigration();

    $names = fn (string $collection): array => array_column(Schema::connection('mongodb')->getIndexes($collection), 'name');

    expect($names('incidents'))->toContain('incidents_project_status_priority_idx', 'incidents_project_reported_idx')
        ->and($names('incident_declarations'))->toContain('incident_declarations_project_uidx')
        ->and($names('delivery_items'))->toContain('delivery_items_project_scope_uidx');
});

it('solo admite una declaración por proyecto y una entrega por proyecto y elemento', function (): void {
    $this->cleanSpec007Collections();
    runIncidentIndexMigration();

    IncidentDeclaration::query()->create(['project_id' => 'p1', 'declared_by' => 'u1', 'declared_at' => now()]);
    DeliveryItem::query()->create(['project_id' => 'p1', 'scope_item_id' => 's1', 'status' => 'presented', 'history' => []]);

    expect(fn () => IncidentDeclaration::query()->create(['project_id' => 'p1', 'declared_by' => 'u2', 'declared_at' => now()]))->toThrow(Exception::class)
        ->and(fn () => DeliveryItem::query()->create(['project_id' => 'p1', 'scope_item_id' => 's1', 'status' => 'presented', 'history' => []]))->toThrow(Exception::class);

    DeliveryItem::query()->create(['project_id' => 'p1', 'scope_item_id' => 's2', 'status' => 'presented', 'history' => []]);
    expect(DeliveryItem::query()->count())->toBe(2);
});
