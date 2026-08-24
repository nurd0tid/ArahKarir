<?php

namespace App\Services\Gamification;

use App\Data\Gamification\XpLevelProgress;
use App\Models\Season;
use App\Models\User;

final readonly class MemberXpResolver
{
    public function __construct(private XpLevelResolver $levels) {}

    public function resolve(User $user, ?Season $season = null): XpLevelProgress
    {
        $xp = $user->xpLedgerEntries()
            ->when($season instanceof Season, fn ($query) => $query->where(fn ($scope) => $scope->whereNull('season_id')->orWhere('season_id', $season->getKey())))
            ->sum('points');

        return $this->levels->resolve((int) $xp);
    }
}
