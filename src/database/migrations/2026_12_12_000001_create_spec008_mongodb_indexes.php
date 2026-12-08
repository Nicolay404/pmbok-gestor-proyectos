<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Índices de Seguimiento, control y cambios de la spec 008 (specs/008-seguimiento-control/data-model.md).
 * Garantizan unicidad del código por proyecto en solicitudes de cambio, una declaración por proyecto
 * y consultas eficientes filtradas por `project_id`.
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
        'evm_snapshots' => [
            'evm_snapshots_project_cutoff_idx' => [['project_id' => 1, 'cut_off_date' => -1, 'created_at' => -1], false],
        ],
        'change_requests' => [
            'change_requests_project_code_uidx' => [['project_id' => 1, 'code' => 1], true],
            'change_requests_project_status_idx' => [['project_id' => 1, 'status' => 1, 'created_at' => -1], false],
        ],
        'change_declarations' => [
            'change_declarations_project_uidx' => [['project_id' => 1], true],
        ],
        'risks' => [
            'risks_project_status_severity_idx' => [['project_id' => 1, 'status' => 1, 'severity' => -1], false],
        ],
        'lessons_learned' => [
            'lessons_learned_project_domain_idx' => [['project_id' => 1, 'domain' => 1, 'recorded_on' => -1], false],
            'lessons_learned_project_category_idx' => [['project_id' => 1, 'category' => 1, 'recorded_on' => -1], false],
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
