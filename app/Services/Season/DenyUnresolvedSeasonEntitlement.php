<?php

namespace App\Services\Season;

use App\Contracts\Season\SeasonEntitlementChecker;
use App\Models\User;

final class DenyUnresolvedSeasonEntitlement implements SeasonEntitlementChecker
{
    public function allows(User $user, string $entitlementCode): bool
    {
        return false;
    }
}
