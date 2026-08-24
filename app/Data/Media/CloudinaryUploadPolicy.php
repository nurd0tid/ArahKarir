<?php

namespace App\Data\Media;

final readonly class CloudinaryUploadPolicy
{
    /**
     * @param  list<string>  $formats
     * @param  list<string>  $mimeTypes
     */
    public function __construct(
        public string $purpose,
        public string $resourceType,
        public string $deliveryType,
        public string $visibility,
        public string $folder,
        public int $maxBytes,
        public array $formats,
        public array $mimeTypes,
    ) {}
}
