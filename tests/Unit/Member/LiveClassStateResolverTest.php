<?php

use App\Enums\LiveClassState;
use App\Models\LiveClass;
use App\Services\Learning\LiveClassStateResolver;
use Carbon\CarbonImmutable;

function liveClassForState(string $status, CarbonImmutable $startsAt, CarbonImmutable $endsAt): LiveClass
{
    return new LiveClass(['status' => $status, 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'join_window_open_at' => $startsAt->subMinutes(30), 'join_window_close_at' => $endsAt, 'is_free' => true]);
}

test('live class state is server-derived across canonical lifecycle', function (string $status, int $startsOffsetHours, int $endsOffsetHours, LiveClassState $expected) {
    $now = CarbonImmutable::parse('2026-08-24 12:00:00 UTC');
    $class = liveClassForState($status, $now->addHours($startsOffsetHours), $now->addHours($endsOffsetHours));

    expect(app(LiveClassStateResolver::class)->resolve($class, $now))->toBe($expected);
})->with([
    'draft authoritative' => ['draft', 24, 26, LiveClassState::Draft],
    'scheduled beyond horizon' => ['scheduled', 240, 242, LiveClassState::Scheduled],
    'upcoming inside horizon' => ['scheduled', 24, 26, LiveClassState::Upcoming],
    'live by server clock' => ['scheduled', -1, 1, LiveClassState::Live],
    'ended by server clock' => ['scheduled', -3, -1, LiveClassState::Ended],
    'cancelled authoritative' => ['cancelled', 24, 26, LiveClassState::Cancelled],
]);
