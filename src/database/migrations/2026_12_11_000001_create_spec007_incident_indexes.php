<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Índices de los incidentes, las declaraciones y las entregas de la spec 007 (specs/007-fase-ejecucion/data-model.md).
 * Los únicos garantizan una declaración vigente por proyecto y una entrega por proyecto y elemento de alcance.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    /**
     * Colección => [nombre del índice => [campos, único]].
     *
     * @var array<string, array<string, array{0: array<string, int>, 1: bool}>>
     */
    private const array INDEXES = [
        'incidents' => [
            'incidents_project_status_priority_idx' => [['project_id' => 1, 'status' => 1, 'priority' => 1], false],
            'incidents_project_reported_idx' => [['project_id' => 1, 'reported_on' => -1], false],
        ],
        'incident_declarations' => [
            'incident_declarations_project_uidx' => [['project_id' => 1], true],
        ],
        'delivery_items' => [
            'delivery_items_project_scope_uidx' => [['project_id' => 1, 'scope_item_id' => 1], true],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $collectionName => $indexes) {
            Schema::connection('mongodb')->table($collectionName, function (Blueprint $collection) use ($indexes): void {
                foreach ($indexes as $name => [$fields, $unique]) {
                    if ($collection->hasIndex($name)) {
                        continue;
                    }

                    $unique ? $collection->unique($fields, $name) : $collection->index($fields, $name);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $collectionName => $indexes) {
            Schema::connection('mongodb')->table($collectionName, function (Blueprint $collection) use ($indexes): void {
                foreach (array_keys($indexes) as $name) {
                    if ($collection->hasIndex($name)) {
                        $collection->dropIndex($name);
                    }
                }
            });
        }
    }
};
