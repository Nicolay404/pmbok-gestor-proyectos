<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('users', function (Blueprint $collection): void {
            if (! $collection->hasIndex('users_email_unique') && ! $collection->hasIndex('email_1')) {
                $collection->unique('email', 'users_email_unique');
            }

            if (! $collection->hasIndex('users_role_active_idx')) {
                $collection->index(['role' => 1, 'active' => 1], 'users_role_active_idx');
            }
        });

        Schema::connection('mongodb')->table('password_reset_tokens', function (Blueprint $collection): void {
            if (! $collection->hasIndex('password_reset_tokens_email_unique') && ! $collection->hasIndex('email_1')) {
                $collection->unique('email', 'password_reset_tokens_email_unique');
            }

            if (! $collection->hasIndex('password_reset_tokens_expires_ttl')) {
                $collection->index(['expires_at' => 1], 'password_reset_tokens_expires_ttl', null, ['expireAfterSeconds' => 0]);
            }
        });

        Schema::connection('mongodb')->table('audit_logs', function (Blueprint $collection): void {
            if (! $collection->hasIndex('audit_logs_occurred_at_desc')) {
                $collection->index(['occurred_at' => -1], 'audit_logs_occurred_at_desc');
            }

            if (! $collection->hasIndex('audit_logs_actor_occurred_idx')) {
                $collection->index(['actor_id' => 1, 'occurred_at' => -1], 'audit_logs_actor_occurred_idx');
            }

            if (! $collection->hasIndex('audit_logs_action_occurred_idx')) {
                $collection->index(['action' => 1, 'occurred_at' => -1], 'audit_logs_action_occurred_idx');
            }

            if (! $collection->hasIndex('audit_logs_subject_occurred_idx')) {
                $collection->index(
                    ['subject_type' => 1, 'subject_id' => 1, 'occurred_at' => -1],
                    'audit_logs_subject_occurred_idx',
                );
            }
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('users', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('users_role_active_idx');
        });

        Schema::connection('mongodb')->table('password_reset_tokens', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('password_reset_tokens_expires_ttl');
        });

        Schema::connection('mongodb')->table('audit_logs', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('audit_logs_occurred_at_desc');
            $collection->dropIndexIfExists('audit_logs_actor_occurred_idx');
            $collection->dropIndexIfExists('audit_logs_action_occurred_idx');
            $collection->dropIndexIfExists('audit_logs_subject_occurred_idx');
        });
    }
};
