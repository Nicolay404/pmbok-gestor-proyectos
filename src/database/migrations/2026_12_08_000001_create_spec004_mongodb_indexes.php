<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Índices de la spec 004 (specs/004-fase-inicio/data-model.md, sección "Índices").
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('stakeholders', function (Blueprint $collection): void {
            if (! $collection->hasIndex('stakeholders_project_status_name_idx')) {
                $collection->index(['project_id' => 1, 'status' => 1, 'name' => 1], 'stakeholders_project_status_name_idx');
            }
        });

        Schema::connection('mongodb')->table('project_charters', function (Blueprint $collection): void {
            if (! $collection->hasIndex('project_charters_project_unique')) {
                $collection->unique('project_id', 'project_charters_project_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('stakeholders', function (Blueprint $collection): void {
            if ($collection->hasIndex('stakeholders_project_status_name_idx')) {
                $collection->dropIndex('stakeholders_project_status_name_idx');
            }
        });

        Schema::connection('mongodb')->table('project_charters', function (Blueprint $collection): void {
            if ($collection->hasIndex('project_charters_project_unique')) {
                $collection->dropIndex('project_charters_project_unique');
            }
        });
    }
};
