<?php

namespace App\Data\Learning;

final readonly class StageCatalogItem
{
    public function __construct(
        public string $publicId,
        public string $code,
        public string $name,
        public string $intro,
        public int $moduleCount,
        public string $url,
    ) {}
}
