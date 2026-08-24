<?php

namespace App\Services\Media;

use App\Data\Media\CloudinaryAssetMetadata;
use App\Exceptions\MediaProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final readonly class CloudinaryAssetInspector
{
    public function __construct(private CloudinaryCredentials $credentials) {}

    public function inspect(string $publicId, string $resourceType, string $deliveryType): CloudinaryAssetMetadata
    {
        $credentials = $this->credentials->get();
        $encodedPublicId = rawurlencode($publicId);

        try {
            $response = Http::withBasicAuth($credentials['api_key'], $credentials['api_secret'])
                ->acceptJson()
                ->timeout(15)
                ->get("https://api.cloudinary.com/v1_1/{$credentials['cloud_name']}/resources/{$resourceType}/{$deliveryType}/{$encodedPublicId}");
        } catch (ConnectionException) {
            throw new MediaProviderException('MEDIA_PROVIDER_UNAVAILABLE', 'Metadata media belum dapat diverifikasi.');
        }

        if ($response->status() === 404) {
            throw new MediaProviderException('MEDIA_NOT_FOUND', 'Media tidak ditemukan pada provider.', 404);
        }
        if (! $response->successful()) {
            throw new MediaProviderException('MEDIA_PROVIDER_UNAVAILABLE', 'Metadata media belum dapat diverifikasi.');
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new MediaProviderException('MEDIA_PROVIDER_INVALID_RESPONSE', 'Respons metadata media tidak valid.');
        }

        $format = is_string($payload['format'] ?? null) ? mb_strtolower($payload['format']) : '';
        $actualResourceType = is_string($payload['resource_type'] ?? null) ? $payload['resource_type'] : '';
        $actualDeliveryType = is_string($payload['type'] ?? null) ? $payload['type'] : '';
        $mimeType = is_string($payload['mime_type'] ?? null)
            ? mb_strtolower($payload['mime_type'])
            : $this->mimeTypeFor($actualResourceType, $format);

        if (! is_string($payload['public_id'] ?? null)
            || ! is_numeric($payload['bytes'] ?? null)
            || ! is_numeric($payload['version'] ?? null)
            || $format === ''
            || $mimeType === '') {
            throw new MediaProviderException('MEDIA_PROVIDER_INVALID_RESPONSE', 'Respons metadata media tidak lengkap.');
        }

        return new CloudinaryAssetMetadata(
            publicId: $payload['public_id'],
            resourceType: $actualResourceType,
            deliveryType: $actualDeliveryType,
            format: $format,
            mimeType: $mimeType,
            bytes: (int) $payload['bytes'],
            version: (int) $payload['version'],
            width: is_numeric($payload['width'] ?? null) ? (int) $payload['width'] : null,
            height: is_numeric($payload['height'] ?? null) ? (int) $payload['height'] : null,
            durationSeconds: is_numeric($payload['duration'] ?? null) ? (float) $payload['duration'] : null,
            checksum: is_string($payload['etag'] ?? null) ? $payload['etag'] : null,
        );
    }

    private function mimeTypeFor(string $resourceType, string $format): string
    {
        return match ($resourceType.':'.$format) {
            'image:jpg', 'image:jpeg' => 'image/jpeg',
            'image:png' => 'image/png',
            'image:webp' => 'image/webp',
            'image:avif' => 'image/avif',
            'video:mp4' => 'video/mp4',
            'video:webm' => 'video/webm',
            'video:mov' => 'video/quicktime',
            'raw:pdf' => 'application/pdf',
            default => '',
        };
    }
}
