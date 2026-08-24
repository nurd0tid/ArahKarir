<?php

namespace App\Services\Learning;

use App\Enums\LiveClassState;
use App\Enums\LiveClassStatus;
use App\Models\LiveClass;
use Carbon\CarbonInterface;

final class LiveClassStateResolver
{
    public function resolve(LiveClass $liveClass, ?CarbonInterface $now = null): LiveClassState
    {
        $now ??= now();

        if ($liveClass->statusValue() === LiveClassStatus::Cancelled) {
            return LiveClassState::Cancelled;
        }
        if ($liveClass->statusValue() === LiveClassStatus::Draft) {
            return LiveClassState::Draft;
        }
        if ($now->greaterThanOrEqualTo($liveClass->ends_at)) {
            return LiveClassState::Ended;
        }
        if ($now->greaterThanOrEqualTo($liveClass->starts_at)) {
            return LiveClassState::Live;
        }

        $horizon = max(1, (int) config('learning.live_class_upcoming_horizon_hours', 168));

        return $now->diffInHours($liveClass->starts_at, false) <= $horizon
            ? LiveClassState::Upcoming
            : LiveClassState::Scheduled;
    }
}
