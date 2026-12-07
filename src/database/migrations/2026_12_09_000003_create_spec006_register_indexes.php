<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Índices de la parte P2 de la spec 006 (specs/006-fase-planificacion/data-model.md, secciones "Índices").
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
        'team_members' => ['team_members_project_left_name_idx' => [['project_id' => 1, 'left_on' => 1, 'name' => 1], false]],
        'raci_assignments' => ['raci_assignments_cell_unique' => [['project_id' => 1, 'scope_item_id' => 1, 'member_id' => 1], true]],
        'risks' => ['risks_project_severity_idx' => [['project_id' => 1, 'severity' => -1], false]],
        'risk_categories' => ['risk_categories_name_key_unique' => [['name_key' => 1], true]],
        'communications' => ['communications_project_idx' => [['project_id' => 1, 'created_at' => 1], false]],
        'quality_criteria' => ['quality_criteria_project_idx' => [['project_id' => 1], false]],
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
