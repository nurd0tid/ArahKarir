<?php

namespace App\Data\Media;

final readonly class UploadedProfilePhoto
{
    public function __construct(
        public string $cloudinaryPublicId,
        public string $format,
        public string $mimeType,
        public int $bytes,
        public ?int $width,
        public ?int $height,
        public int $providerVersion,
        public ?string $originalFilename,
        public string $folder,
    ) {}
}
