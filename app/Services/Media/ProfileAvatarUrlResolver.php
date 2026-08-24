<?php

namespace App\Services\Media;

use App\Enums\AvatarKind;
use App\Models\MemberProfile;

final class ProfileAvatarUrlResolver
{
    public function resolve(?MemberProfile $profile): string
    {
        if ($profile?->avatar_kind === AvatarKind::Photo && $profile->avatarMediaAsset?->status === 'ready') {
            $cloudName = config('services.cloudinary.cloud_name');
            $asset = $profile->avatarMediaAsset;

            if (is_string($cloudName) && $cloudName !== '' && $asset->provider_version !== null) {
                $path = implode('/', array_map('rawurlencode', explode('/', $asset->cloudinary_public_id)));

                return "https://res.cloudinary.com/{$cloudName}/image/upload/c_fill,g_auto,h_256,w_256,q_auto,f_auto/v{$asset->provider_version}/{$path}.{$asset->format}";
            }
        }

        return match ($profile?->avatar_kind) {
            AvatarKind::PresetFemale => asset('images/avatar-presets/preset-female.png'),
            default => asset('images/avatar-presets/preset-male.png'),
        };
    }
}
