<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }

    public function view(User $user, User $target): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }

    public function create(User $user): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }

    public function deactivate(User $user, User $target): bool
    {
        return $user->isActive()
            && $user->isSuperadmin()
            && (string) $user->getKey() !== (string) $target->getKey();
    }

    public function reactivate(User $user, User $target): bool
    {
        return $user->isActive() && $user->isSuperadmin();
    }

    public function delete(User $user, User $target): bool
    {
        return false;
    }
}
