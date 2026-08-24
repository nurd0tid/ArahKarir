<?php

namespace App\Services\Member;

use App\Data\Member\ProfileCompletionResult;
use App\Enums\AvatarKind;
use App\Enums\EducationChoice;
use App\Models\MemberProfile;
use App\Models\User;
use App\Models\UserSeasonPreference;

final class ProfileCompletionResolver
{
    public function resolve(
        User $user,
        ?MemberProfile $profile = null,
        ?UserSeasonPreference $seasonPreference = null,
    ): ProfileCompletionResult {
        $profile ??= $user->memberProfile()->with('avatarMediaAsset')->first();
        $seasonPreference ??= $user->seasonPreference()->first();
        $checks = [
            'full_name' => trim($user->name) !== '',
            'username' => $profile instanceof MemberProfile && trim((string) $profile->username) !== '',
            'verified_email' => $user->email_verified_at !== null,
            'phone_whatsapp' => $profile instanceof MemberProfile && trim((string) $profile->phone_whatsapp) !== '',
            'province' => $profile instanceof MemberProfile && $profile->province_id !== null,
            'city' => $profile instanceof MemberProfile && $profile->city_id !== null,
            'university' => $profile instanceof MemberProfile && $this->educationSatisfied(
                $profile->university_choice,
                $profile->university_id,
                $profile->university_other,
            ),
            'major' => $profile instanceof MemberProfile && $this->educationSatisfied(
                $profile->major_choice,
                $profile->major_id,
                $profile->major_other,
            ),
            'graduation_year' => $profile instanceof MemberProfile && $profile->graduation_year !== null,
            'know_us_from' => $profile instanceof MemberProfile && trim((string) $profile->know_us_from) !== '',
            'active_season' => $seasonPreference instanceof UserSeasonPreference
                && $seasonPreference->getAttribute('season_id') !== null,
            'avatar' => $profile instanceof MemberProfile && $this->avatarSatisfied($profile),
        ];
        $completeCount = count(array_filter($checks));
        $percent = (int) floor(($completeCount / count($checks)) * 100);

        return new ProfileCompletionResult(
            percent: $percent,
            complete: $completeCount === count($checks),
            missing: array_keys(array_filter($checks, fn (bool $complete): bool => ! $complete)),
        );
    }

    private function educationSatisfied(EducationChoice|string|null $choice, mixed $catalogId, mixed $other): bool
    {
        $value = $choice instanceof EducationChoice ? $choice : EducationChoice::tryFrom((string) $choice);

        return match ($value) {
            EducationChoice::Catalog => $catalogId !== null,
            EducationChoice::Other => trim((string) $other) !== '',
            EducationChoice::NotApplicable => true,
            null => false,
        };
    }

    private function avatarSatisfied(MemberProfile $profile): bool
    {
        $kind = $profile->avatar_kind;

        if ($kind === AvatarKind::PresetFemale || $kind === AvatarKind::PresetMale) {
            return true;
        }

        return $kind === AvatarKind::Photo
            && $profile->avatar_media_asset_id !== null
            && $profile->avatarMediaAsset?->status === 'ready';
    }
}
