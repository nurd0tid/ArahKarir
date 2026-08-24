<?php

namespace App\Services\Media;

use App\Exceptions\MediaProviderException;
use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CloudinaryUploadFinalizer
{
    public function __construct(
        private CloudinaryCredentials $credentials,
        private CloudinaryAssetInspector $inspector,
        private CloudinaryUploadPolicyResolver $policies,
    ) {}

    public function finalize(User $actor, string $assetPublicId, string $providerPublicId, int $version, string $signature): MediaAsset
    {
        $credentials = $this->credentials->get();
        $expectedSignature = sha1("public_id={$providerPublicId}&version={$version}{$credentials['api_secret']}");

        if (! hash_equals($expectedSignature, $signature)) {
            throw new MediaProviderException('MEDIA_UPLOAD_SIGNATURE_INVALID', 'Respons upload media tidak dapat diverifikasi.', 422);
        }

        return DB::transaction(function () use ($actor, $assetPublicId, $providerPublicId, $version): MediaAsset {
            $asset = MediaAsset::query()->where('public_id', $assetPublicId)->lockForUpdate()->firstOrFail();

            if ((int) $asset->created_by_user_id !== (int) $actor->getKey()) {
                throw new MediaProviderException('MEDIA_ACCESS_DENIED', 'Media bukan milik sesi upload ini.', 403);
            }
            if ($asset->status === 'ready') {
                return $asset;
            }
            if ($asset->status !== 'uploading' || ! hash_equals((string) $asset->cloudinary_public_id, $providerPublicId)) {
                throw new MediaProviderException('MEDIA_UPLOAD_CONFLICT', 'Sesi upload media tidak lagi valid.', 409);
            }

            $metadata = $this->inspector->inspect($providerPublicId, (string) $asset->resource_type, (string) $asset->delivery_type);
            if (! hash_equals($providerPublicId, $metadata->publicId) || $metadata->version !== $version) {
                throw new MediaProviderException('MEDIA_UPLOAD_METADATA_MISMATCH', 'Metadata provider tidak sesuai respons upload.', 422);
            }

            $policy = $this->policies->resolve((string) $asset->purpose);
            $this->policies->validateProviderMetadata($policy, $metadata);

            $asset->forceFill([
                'resource_type' => $metadata->resourceType,
                'delivery_type' => $metadata->deliveryType,
                'format' => $metadata->format,
                'mime_type' => $metadata->mimeType,
                'bytes' => $metadata->bytes,
                'width' => $metadata->width,
                'height' => $metadata->height,
                'duration_seconds' => $metadata->durationSeconds,
                'provider_version' => $metadata->version,
                'checksum' => $metadata->checksum,
                'status' => 'ready',
            ])->save();

            return $asset->fresh() ?? $asset;
        }, 3);
    }
}
