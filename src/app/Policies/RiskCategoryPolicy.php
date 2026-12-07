<?php

namespace App\Policies;

use App\Models\RiskCategory;
use App\Models\User;

/**
 * Catálogo de categorías de riesgo: solo el Superadmin activo lo consulta y lo gestiona (FR-020).
 */
class RiskCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, RiskCategory $category): bool
    {
        return $this->viewAny($user);
    }
}
