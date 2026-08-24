<?php

namespace App\Data\Season;

use App\Models\Season;

final readonly class MemberSeasonContext
{
    /** @param array<int, SeasonOption> $options */
    public function __construct(
        public array $options,
        public ?Season $activeSeason,
    ) {}
}
