<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Índices de la parte P1 de la spec 006 (specs/006-fase-planificacion/data-model.md, secciones "Índices").
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('project_plans', function (Blueprint $collection): void {
            if (! $collection->hasIndex('project_plans_project_unique')) {
                $collection->unique('project_id', 'project_plans_project_unique');
            }
        });

        Schema::connection('mongodb')->table('plan_baselines', function (Blueprint $collection): void {
            if (! $collection->hasIndex('plan_baselines_project_kind_version_unique')) {
                $collection->unique(['project_id' => 1, 'kind' => 1, 'version' => 1], 'plan_baselines_project_kind_version_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('project_plans', function (Blueprint $collection): void {
            if ($collection->hasIndex('project_plans_project_unique')) {
                $collection->dropIndex('project_plans_project_unique');
            }
        });

        Schema::connection('mongodb')->table('plan_baselines', function (Blueprint $collection): void {
            if ($collection->hasIndex('plan_baselines_project_kind_version_unique')) {
                $collection->dropIndex('plan_baselines_project_kind_version_unique');
            }
        });
    }
};
