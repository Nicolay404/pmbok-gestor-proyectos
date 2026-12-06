<?php

namespace App\Policies;

use App\Models\ProjectStatusSetting;
use App\Models\User;

/**
 * Catálogo de estados de proyecto: solo lo edita el Superadmin activo (FR-019a).
 */
class ProjectStatusSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }

    public function update(User $user, ProjectStatusSetting $setting): bool
    {
        return $this->viewAny($user);
    }
}
