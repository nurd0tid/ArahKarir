<?php

namespace App\Services\Season;

use App\Contracts\Season\SeasonEntitlementChecker;
use App\Data\Season\SeasonAccessDecision;
use App\Enums\SeasonStatus;
use App\Models\Season;
use App\Models\User;

final readonly class SeasonAccessResolver
{
    public function __construct(private SeasonEntitlementChecker $entitlements) {}

    public function resolve(User $user, Season $season): SeasonAccessDecision
    {
        $visible = $season->is_selectable
            && in_array($season->status, [SeasonStatus::Upcoming, SeasonStatus::Active, SeasonStatus::Archived], true);

        if (! $visible) {
            return new SeasonAccessDecision(false, false, 'SEASON_NOT_VISIBLE');
        }

        if (! $season->requires_entitlement) {
            return new SeasonAccessDecision(true, true);
        }

        $entitlementCode = $season->required_entitlement_code;

        if (is_string($entitlementCode) && $entitlementCode !== '' && $this->entitlements->allows($user, $entitlementCode)) {
            return new SeasonAccessDecision(true, true);
        }

        return new SeasonAccessDecision(true, false, 'SEASON_ENTITLEMENT_REQUIRED');
    }
}
