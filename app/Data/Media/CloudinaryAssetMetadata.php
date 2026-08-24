<?php

namespace App\Data\Media;

final readonly class CloudinaryAssetMetadata
{
    public function __construct(
        public string $publicId,
        public string $resourceType,
        public string $deliveryType,
        public string $format,
        public string $mimeType,
        public int $bytes,
        public int $version,
        public ?int $width,
        public ?int $height,
        public ?float $durationSeconds,
        public ?string $checksum,
    ) {}
}
