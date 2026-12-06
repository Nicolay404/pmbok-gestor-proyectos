<?php

namespace Database\Seeders;

use App\Enums\ProjectStatus;
use App\Models\ProjectStatusSetting;
use Illuminate\Database\Seeder;

/**
 * Catálogo de los 4 estados de proyecto (FR-019a). Inserta solo los que faltan, sin pisar cambios del Superadmin.
 */
class ProjectStatusSeeder extends Seeder
{
    public function run(): void
    {
        foreach (ProjectStatus::cases() as $status) {
            if (ProjectStatusSetting::query()->where('key', $status->value)->exists()) {
                continue;
            }

            ProjectStatusSetting::defaultFor($status)->save();
        }
    }
}
