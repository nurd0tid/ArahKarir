<?php

namespace App\Data\Commerce;

final readonly class PublicPlanCard
{
    /** @param list<array{label: string, included: bool}> $benefits */
    public function __construct(
        public string $code,
        public string $name,
        public string $description,
        public string $price,
        public ?string $originalPrice,
        public string $duration,
        public array $benefits,
        public bool $featured,
    ) {}
}
