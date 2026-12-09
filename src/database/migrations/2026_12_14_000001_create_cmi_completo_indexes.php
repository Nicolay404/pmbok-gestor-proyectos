<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Índices de MongoDB para el CMI completo (spec 010, specs/010-cmi-completo/data-model.md).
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
        'kpi_settings' => [
            'kpi_settings_code_unique' => [['code' => 1], true],
            'kpi_settings_perspective_idx' => [['perspective' => 1], false],
        ],
        'dashboard_defaults' => [
            'dashboard_defaults_scope_role_unique' => [['scope' => 1, 'role' => 1], true],
        ],
        'sponsor_satisfactions' => [
            'sponsor_satisfactions_project_date_idx' => [['project_id' => 1, 'evaluated_on' => -1], false],
        ],
        'training_records' => [
            'training_records_project_date_idx' => [['project_id' => 1, 'trained_on' => -1], false],
            'training_records_project_member_idx' => [['project_id' => 1, 'team_member_id' => 1], false],
        ],
        'kpi_snapshots' => [
            'kpi_snapshots_project_cutoff_idx' => [['project_id' => 1, 'cut_off_date' => -1, 'created_at' => -1], false],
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
