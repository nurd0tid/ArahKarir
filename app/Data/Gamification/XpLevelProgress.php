<?php

namespace App\Data\Gamification;

final readonly class XpLevelProgress
{
    public function __construct(
        public int $xp,
        public int $level,
        public string $label,
        public int $levelFloor,
        public ?int $nextLevelAt,
        public int $progressPercent,
        public int $remainingXp,
    ) {}
}
