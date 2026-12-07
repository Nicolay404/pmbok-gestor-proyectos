<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Índices de la spec 003 (specs/003-portafolio-fases/data-model.md, sección "Índices").
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('projects', function (Blueprint $collection): void {
            if (! $collection->hasIndex('projects_manager_updated_idx')) {
                $collection->index(['manager_id' => 1, 'updated_at' => -1], 'projects_manager_updated_idx');
            }

            if (! $collection->hasIndex('projects_updated_idx')) {
                $collection->index(['updated_at' => -1], 'projects_updated_idx');
            }

            if (! $collection->hasIndex('projects_phase_status_idx')) {
                $collection->index(['current_phase' => 1, 'status' => 1], 'projects_phase_status_idx');
            }
        });

        Schema::connection('mongodb')->table('deliverable_templates', function (Blueprint $collection): void {
            if (! $collection->hasIndex('deliverable_templates_key_unique')) {
                $collection->unique('key', 'deliverable_templates_key_unique');
            }

            if (! $collection->hasIndex('deliverable_templates_phase_active_order_idx')) {
                $collection->index(['phase' => 1, 'active' => 1, 'order' => 1], 'deliverable_templates_phase_active_order_idx');
            }
        });

        Schema::connection('mongodb')->table('project_statuses', function (Blueprint $collection): void {
            if (! $collection->hasIndex('project_statuses_key_unique')) {
                $collection->unique('key', 'project_statuses_key_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('projects', function (Blueprint $collection): void {
            foreach (['projects_manager_updated_idx', 'projects_updated_idx', 'projects_phase_status_idx'] as $index) {
                if ($collection->hasIndex($index)) {
                    $collection->dropIndex($index);
                }
            }
        });

        Schema::connection('mongodb')->table('deliverable_templates', function (Blueprint $collection): void {
            foreach (['deliverable_templates_key_unique', 'deliverable_templates_phase_active_order_idx'] as $index) {
                if ($collection->hasIndex($index)) {
                    $collection->dropIndex($index);
                }
            }
        });

        Schema::connection('mongodb')->table('project_statuses', function (Blueprint $collection): void {
            if ($collection->hasIndex('project_statuses_key_unique')) {
                $collection->dropIndex('project_statuses_key_unique');
            }
        });
    }
};
