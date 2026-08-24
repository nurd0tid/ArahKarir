<?php

namespace App\Services\Gamification;

use App\Data\Gamification\XpLevelProgress;
use LogicException;

final readonly class XpLevelResolver
{
    public function resolve(int $xp): XpLevelProgress
    {
        $xp = max(0, $xp);
        $levels = config('gamification.levels');
        if (! is_array($levels) || $levels === []) {
            throw new LogicException('Konfigurasi level XP belum tersedia.');
        }

        $normalized = collect($levels)
            ->filter(fn (mixed $level): bool => is_array($level) && isset($level['level'], $level['label'], $level['xp']))
            ->sortBy(fn (array $level): int => (int) $level['xp'])
            ->values();
        $current = $normalized->last(fn (array $level): bool => (int) $level['xp'] <= $xp) ?? $normalized->first();
        if (! is_array($current)) {
            throw new LogicException('Konfigurasi level XP tidak valid.');
        }
        $currentIndex = $normalized->search(fn (array $level): bool => (int) $level['level'] === (int) $current['level']);
        $next = is_int($currentIndex) ? $normalized->get($currentIndex + 1) : null;
        $floor = (int) $current['xp'];
        $nextTarget = is_array($next) ? (int) $next['xp'] : null;
        $span = $nextTarget === null ? 0 : $nextTarget - $floor;
        $progress = $nextTarget === null ? 100 : (int) floor(min(1, max(0, ($xp - $floor) / max(1, $span))) * 100);

        return new XpLevelProgress(
            xp: $xp,
            level: (int) $current['level'],
            label: (string) $current['label'],
            levelFloor: $floor,
            nextLevelAt: $nextTarget,
            progressPercent: $progress,
            remainingXp: $nextTarget === null ? 0 : max(0, $nextTarget - $xp),
        );
    }
}
