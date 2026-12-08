<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Índices de las tareas y los registros de trabajo de la spec 007 (specs/007-fase-ejecucion/data-model.md, "Índices").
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
        'tasks' => [
            'tasks_project_status_idx' => [['project_id' => 1, 'status' => 1], false],
            'tasks_project_activity_idx' => [['project_id' => 1, 'activity_id' => 1], false],
            'tasks_project_backlog_idx' => [['project_id' => 1, 'backlog_item_id' => 1], false],
        ],
        'work_logs' => [
            'work_logs_project_task_date_idx' => [['project_id' => 1, 'task_id' => 1, 'worked_on' => -1], false],
            'work_logs_project_date_idx' => [['project_id' => 1, 'worked_on' => -1], false],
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
