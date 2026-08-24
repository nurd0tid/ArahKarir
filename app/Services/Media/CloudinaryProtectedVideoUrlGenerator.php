<?php

namespace App\Services\Media;

use App\Contracts\Media\ProtectedVideoUrlGenerator;
use App\Exceptions\ProtectedVideoUnavailable;
use App\Models\MediaAsset;
use App\Models\VideoLesson;
use Cloudinary\Cloudinary;
use Throwable;

final readonly class CloudinaryProtectedVideoUrlGenerator implements ProtectedVideoUrlGenerator
{
    public function __construct(private CloudinaryCredentials $credentials) {}

    public function temporaryUrl(VideoLesson $video): string
    {
        $video->loadMissing('mediaAsset');
        $asset = $video->mediaAsset;

        if (! $asset instanceof MediaAsset
            || $asset->status !== 'ready'
            || $asset->visibility !== 'protected'
            || $asset->resource_type !== 'video'
            || ! in_array($asset->delivery_type, ['private', 'authenticated'], true)
            || ! hash_equals((string) $asset->cloudinary_public_id, (string) $video->provider_asset_id)) {
            throw new ProtectedVideoUnavailable('Metadata video terlindungi tidak valid.');
        }

        try {
            $credentials = $this->credentials->get();
            $cloudinary = new Cloudinary(['cloud' => $credentials, 'url' => ['secure' => true]]);
            $ttl = max(60, min(900, (int) config('media.cloudinary.delivery_ttl_seconds', 300)));

            return $cloudinary->uploadApi()->privateDownloadUrl(
                (string) $asset->cloudinary_public_id,
                (string) $asset->format,
                [
                    'resource_type' => 'video',
                    'type' => (string) $asset->delivery_type,
                    'expires_at' => now()->addSeconds($ttl)->timestamp,
                    'attachment' => false,
                ],
            );
        } catch (Throwable) {
            throw new ProtectedVideoUnavailable('Video terlindungi belum tersedia.');
        }
    }
}
