<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\User;

final class UserAccessPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('users.view') || $actor->can('roles.view');
    }

    public function updateRole(User $actor, User $target): bool
    {
        return $actor->can('roles.manage') && $target->exists;
    }

    public function requestPasswordReset(User $actor, User $target): bool
    {
        return $actor->can('users.update')
            && $target->exists
            && $target->hasAnyRole([
                RoleName::Superadmin->value,
                RoleName::Admin->value,
                RoleName::Staff->value,
                RoleName::CustomerService->value,
            ]);
    }
}
