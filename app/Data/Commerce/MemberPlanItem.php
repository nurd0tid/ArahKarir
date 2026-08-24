<?php

namespace App\Data\Commerce;

final readonly class MemberPlanItem
{
    /** @param list<string> $features */
    public function __construct(
        public string $publicId,
        public string $code,
        public string $name,
        public string $description,
        public string $price,
        public int $amountMinor,
        public string $duration,
        public array $features,
        public bool $featured,
        public bool $active,
        public ?string $activeUntil,
        public bool $purchasable,
        public string $idempotencyKey,
    ) {}
}
