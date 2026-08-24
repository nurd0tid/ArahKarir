<?php

namespace App\Services\Media;

use App\Models\MediaAsset;
use App\Models\User;
use Cloudinary\Api\ApiUtils;
use Illuminate\Support\Str;

final readonly class CloudinaryUploadSigner
{
    public function __construct(
        private CloudinaryCredentials $credentials,
        private CloudinaryUploadPolicyResolver $policies,
    ) {}

    /**
     * @return array{asset: MediaAsset, upload_url: string, upload_parameters: array<string, int|string>, expires_at: string}
     */
    public function issue(User $actor, string $purpose, string $mimeType, int $bytes, string $originalFilename): array
    {
        $policy = $this->policies->resolve($purpose);
        $format = $this->policies->validateDeclaration($policy, $mimeType, $bytes, $originalFilename);
        $credentials = $this->credentials->get();
        $assetPublicId = (string) Str::ulid();
        $cloudinaryPublicId = $policy->folder.'/'.Str::lower($assetPublicId);
        $timestamp = now()->timestamp;
        $ttl = (int) config('media.cloudinary.upload_signature_ttl_seconds', 3600);
        $parameters = [
            'allowed_formats' => implode(',', $policy->formats),
            'overwrite' => 'false',
            'public_id' => $cloudinaryPublicId,
            'timestamp' => $timestamp,
            'type' => $policy->deliveryType,
        ];
        $signature = ApiUtils::signParameters($parameters, $credentials['api_secret']);

        $asset = new MediaAsset([
            'provider' => 'cloudinary',
            'purpose' => $purpose,
            'cloudinary_public_id' => $cloudinaryPublicId,
            'resource_type' => $policy->resourceType,
            'delivery_type' => $policy->deliveryType,
            'format' => $format,
            'mime_type' => mb_strtolower($mimeType),
            'bytes' => $bytes,
            'original_filename' => basename($originalFilename),
            'folder' => $policy->folder,
            'visibility' => $policy->visibility,
            'status' => 'uploading',
        ]);
        $asset->forceFill(['public_id' => $assetPublicId]);
        $asset->createdBy()->associate($actor);
        $asset->save();

        return [
            'asset' => $asset,
            'upload_url' => "https://api.cloudinary.com/v1_1/{$credentials['cloud_name']}/{$policy->resourceType}/upload",
            'upload_parameters' => array_merge($parameters, [
                'api_key' => $credentials['api_key'],
                'signature' => $signature,
            ]),
            'expires_at' => now()->addSeconds($ttl)->utc()->toIso8601String(),
        ];
    }
}
