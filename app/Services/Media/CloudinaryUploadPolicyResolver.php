<?php

namespace App\Services\Media;

use App\Data\Media\CloudinaryAssetMetadata;
use App\Data\Media\CloudinaryUploadPolicy;
use Illuminate\Validation\ValidationException;

final class CloudinaryUploadPolicyResolver
{
    public function resolve(string $purpose): CloudinaryUploadPolicy
    {
        $policy = config("media.purposes.{$purpose}");

        if (! is_array($policy)) {
            throw ValidationException::withMessages(['purpose' => 'Tujuan media tidak didukung.']);
        }

        return new CloudinaryUploadPolicy(
            purpose: $purpose,
            resourceType: (string) $policy['resource_type'],
            deliveryType: (string) $policy['delivery_type'],
            visibility: (string) $policy['visibility'],
            folder: (string) $policy['folder'],
            maxBytes: (int) $policy['max_bytes'],
            formats: array_values($policy['formats']),
            mimeTypes: array_values($policy['mime_types']),
        );
    }

    public function validateDeclaration(CloudinaryUploadPolicy $policy, string $mimeType, int $bytes, string $filename): string
    {
        $format = mb_strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));

        $errors = [];
        if (! in_array(mb_strtolower($mimeType), $policy->mimeTypes, true)) {
            $errors['mime_type'] = ['Tipe MIME media tidak diizinkan untuk tujuan ini.'];
        }
        if ($bytes < 1 || $bytes > $policy->maxBytes) {
            $errors['bytes'] = ['Ukuran media melewati batas yang diizinkan.'];
        }
        if (! in_array($format, $policy->formats, true)) {
            $errors['original_filename'] = ['Ekstensi berkas tidak diizinkan untuk tujuan ini.'];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $format;
    }

    public function validateProviderMetadata(CloudinaryUploadPolicy $policy, CloudinaryAssetMetadata $metadata): void
    {
        $errors = [];
        if ($metadata->resourceType !== $policy->resourceType || $metadata->deliveryType !== $policy->deliveryType) {
            $errors['asset'] = ['Resource atau delivery type provider tidak sesuai kebijakan.'];
        }
        if (! in_array(mb_strtolower($metadata->format), $policy->formats, true)
            || ! in_array(mb_strtolower($metadata->mimeType), $policy->mimeTypes, true)) {
            $errors['asset'] = ['Format aktual media tidak diizinkan.'];
        }
        if ($metadata->bytes < 1 || $metadata->bytes > $policy->maxBytes) {
            $errors['asset'] = ['Ukuran aktual media melewati batas yang diizinkan.'];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
