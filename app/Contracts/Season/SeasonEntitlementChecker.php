<?php

namespace App\Contracts\Season;

use App\Models\User;

interface SeasonEntitlementChecker
{
    public function allows(User $user, string $entitlementCode): bool;
}
