<?php

use App\Services\Gamification\XpLevelResolver;

test('level resolver handles floors boundaries progress and maximum level', function (int $xp, int $level, int $progress, int $remaining) {
    $resolved = app(XpLevelResolver::class)->resolve($xp);

    expect($resolved->xp)->toBe(max(0, $xp))
        ->and($resolved->level)->toBe($level)
        ->and($resolved->progressPercent)->toBe($progress)
        ->and($resolved->remainingXp)->toBe($remaining);
})->with([
    'negative clamps to zero' => [-20, 0, 0, 45],
    'level zero progress' => [20, 0, 44, 25],
    'exact level one' => [45, 1, 0, 105],
    'level two near boundary' => [340, 2, 95, 10],
    'maximum' => [1500, 5, 100, 0],
]);
