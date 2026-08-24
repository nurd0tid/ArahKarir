<?php

namespace App\Data\Season;

final readonly class SeasonAccessDecision
{
    public function __construct(
        public bool $visible,
        public bool $allowed,
        public ?string $reasonCode = null,
    ) {}
}
