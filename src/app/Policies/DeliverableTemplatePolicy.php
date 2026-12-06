<?php

namespace App\Policies;

use App\Models\DeliverableTemplate;
use App\Models\User;

/**
 * Plantilla de entregables por fase: solo la gestiona el Superadmin activo (FR-007, historia 5).
 */
class DeliverableTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isActiveSuperadmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isActiveSuperadmin($user);
    }

    public function update(User $user, DeliverableTemplate $template): bool
    {
        return $this->isActiveSuperadmin($user);
    }

    private function isActiveSuperadmin(User $user): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }
}
