<?php

namespace App\Services\Media;

use App\Contracts\Media\ProfilePhotoStorage;
use App\Data\Media\UploadedProfilePhoto;
use App\Exceptions\ProfilePhotoUploadException;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class CloudinaryProfilePhotoStorage implements ProfilePhotoStorage
{
    public function upload(UploadedFile $file, User $user): UploadedProfilePhoto
    {
        [$cloudName, $apiKey, $apiSecret] = $this->credentials();
        $publicId = 'member-avatars/'.Str::lower((string) Str::ulid());
        $contents = file_get_contents($file->getRealPath());

        if (! is_string($contents)) {
            throw new ProfilePhotoUploadException('Berkas foto tidak dapat dibaca.');
        }

        try {
            $response = Http::withBasicAuth($apiKey, $apiSecret)
                ->acceptJson()
                ->timeout(20)
                ->attach('file', $contents, $file->hashName())
                ->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload", [
                    'public_id' => $publicId,
                    'overwrite' => 'false',
                ]);
        } catch (ConnectionException) {
            throw new ProfilePhotoUploadException('Layanan foto belum dapat dihubungi. Coba lagi atau pilih avatar preset.');
        }

        if (! $response->successful()) {
            throw new ProfilePhotoUploadException('Foto belum dapat disimpan. Coba lagi atau pilih avatar preset.');
        }

        $payload = $response->json();

        if (! is_array($payload)
            || ! is_string($payload['public_id'] ?? null)
            || ! is_numeric($payload['version'] ?? null)
            || ! is_string($payload['signature'] ?? null)
            || ! $this->validResponseSignature($payload, $apiSecret)) {
            throw new ProfilePhotoUploadException('Respons penyimpanan foto tidak valid.');
        }

        return new UploadedProfilePhoto(
            cloudinaryPublicId: $payload['public_id'],
            format: is_string($payload['format'] ?? null) ? $payload['format'] : $file->extension(),
            mimeType: is_string($payload['resource_type'] ?? null) && is_string($file->getMimeType())
                ? $file->getMimeType()
                : 'image/'.$file->extension(),
            bytes: is_numeric($payload['bytes'] ?? null) ? (int) $payload['bytes'] : $file->getSize(),
            width: is_numeric($payload['width'] ?? null) ? (int) $payload['width'] : null,
            height: is_numeric($payload['height'] ?? null) ? (int) $payload['height'] : null,
            providerVersion: (int) $payload['version'],
            originalFilename: $file->getClientOriginalName(),
            folder: 'member-avatars',
        );
    }

    public function delete(string $cloudinaryPublicId): void
    {
        [$cloudName, $apiKey, $apiSecret] = $this->credentials();
        $response = Http::withBasicAuth($apiKey, $apiSecret)
            ->acceptJson()
            ->timeout(20)
            ->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/destroy", [
                'public_id' => $cloudinaryPublicId,
            ]);

        if (! $response->successful()) {
            throw new ProfilePhotoUploadException('Aset foto lama belum dapat dibersihkan.');
        }
    }

    /** @return array{string, string, string} */
    private function credentials(): array
    {
        $cloudName = config('services.cloudinary.cloud_name');
        $apiKey = config('services.cloudinary.api_key');
        $apiSecret = config('services.cloudinary.api_secret');

        if (! is_string($cloudName) || $cloudName === ''
            || ! is_string($apiKey) || $apiKey === ''
            || ! is_string($apiSecret) || $apiSecret === '') {
            throw new ProfilePhotoUploadException('Upload foto belum dikonfigurasi. Pilih avatar preset untuk melanjutkan.');
        }

        return [$cloudName, $apiKey, $apiSecret];
    }

    /** @param array<string, mixed> $payload */
    private function validResponseSignature(array $payload, string $apiSecret): bool
    {
        $expected = sha1('public_id='.$payload['public_id'].'&version='.$payload['version'].$apiSecret);

        return hash_equals($expected, (string) $payload['signature']);
    }
}
