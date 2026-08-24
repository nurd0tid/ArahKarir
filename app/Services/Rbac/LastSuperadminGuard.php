<?php

namespace App\Services\Rbac;

use App\Enums\AccountStatus;
use App\Enums\RoleName;
use App\Exceptions\LastSuperadminProtectionException;
use App\Models\User;

final class LastSuperadminGuard
{
    public function assertMayDelete(User $user): void
    {
        $this->assertAnotherSuperadminExists($user);
    }

    public function assertMayChangeAccountStatus(User $user): void
    {
        $pendingStatus = $user->getAttributes()['account_status'] ?? null;

        if ($user->getRawOriginal('account_status') !== AccountStatus::Active->value
            || $pendingStatus === AccountStatus::Active->value) {
            return;
        }

        $this->assertAnotherSuperadminExists($user);
    }

    private function assertAnotherSuperadminExists(User $user): void
    {
        if (! $user->exists || ! $user->hasRole(RoleName::Superadmin->value)) {
            return;
        }

        if (User::role(RoleName::Superadmin->value)->whereKeyNot($user->getKey())->doesntExist()) {
            throw new LastSuperadminProtectionException;
        }
    }
}
