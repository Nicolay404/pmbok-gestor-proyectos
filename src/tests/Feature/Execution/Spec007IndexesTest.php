<?php

use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

/**
 * @param  string  $file  Nombre del archivo de migración, sin ruta.
 */
function runExecutionMigration(string $file): void
{
    $migration = require database_path('migrations/'.$file);
    $migration->up();
}

/**
 * @return array<string, list<string>>
 */
function executionIndexNames(): array
{
    $names = [];

    foreach (['tasks', 'work_logs'] as $collection) {
        Schema::connection('mongodb')->table($collection, function (Blueprint $table) use ($collection, &$names): void {
            $names[$collection] = array_column($table->getIndexes(), 'name');
        });
    }

    return $names;
}

it('crea los índices de tasks y work_logs y la migración es idempotente (data-model.md)', function (): void {
    $this->cleanSpec007Collections();

    runExecutionMigration('2026_12_10_000001_create_spec007_task_indexes.php');
    runExecutionMigration('2026_12_10_000001_create_spec007_task_indexes.php');

    $names = executionIndexNames();

    expect($names['tasks'])->toContain('tasks_project_status_idx', 'tasks_project_activity_idx', 'tasks_project_backlog_idx')
        ->and($names['work_logs'])->toContain('work_logs_project_task_date_idx', 'work_logs_project_date_idx');
});
