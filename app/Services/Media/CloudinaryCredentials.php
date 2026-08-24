<?php

namespace App\Services\Media;

use App\Exceptions\MediaProviderException;

final class CloudinaryCredentials
{
    /** @return array{cloud_name: string, api_key: string, api_secret: string} */
    public function get(): array
    {
        $credentials = [
            'cloud_name' => config('services.cloudinary.cloud_name'),
            'api_key' => config('services.cloudinary.api_key'),
            'api_secret' => config('services.cloudinary.api_secret'),
        ];

        foreach ($credentials as $value) {
            if (! is_string($value) || $value === '') {
                throw new MediaProviderException('MEDIA_PROVIDER_UNAVAILABLE', 'Penyimpanan media belum dikonfigurasi.');
            }
        }

        /** @var array{cloud_name: string, api_key: string, api_secret: string} $credentials */
        return $credentials;
    }
}
