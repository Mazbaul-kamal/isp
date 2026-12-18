<?php

namespace App\Modules\Core\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('users.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('users.create');
    }

    public function update(User $actor, User $user): bool
    {
        // Only a Super Admin can change a Super Admin account.
        if ($user->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return false;
        }

        return $actor->can('users.update');
    }

    public function delete(User $actor, User $user): bool
    {
        if ($actor->is($user) || ($user->isSuperAdmin() && ! $actor->isSuperAdmin())) {
            return false;
        }

        return $actor->can('users.delete');
    }

    public function restore(User $actor, User $user): bool
    {
        return $actor->can('users.delete');
    }
}
