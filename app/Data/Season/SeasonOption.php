<?php

namespace App\Data\Season;

final readonly class SeasonOption
{
    public function __construct(
        public string $publicId,
        public string $name,
        public string $status,
        public string $statusLabel,
        public ?string $period,
        public bool $active,
        public bool $allowed,
        public bool $premiumOnly,
    ) {}
}
