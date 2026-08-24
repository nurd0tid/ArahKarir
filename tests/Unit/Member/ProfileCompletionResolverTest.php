<?php

use App\Enums\AvatarKind;
use App\Enums\EducationChoice;
use App\Models\MemberProfile;
use App\Models\User;
use App\Models\UserSeasonPreference;
use App\Services\Member\ProfileCompletionResolver;

it('resolves every required profile dimension from durable attributes', function () {
    $user = new User([
        'name' => 'Nadia Aulia',
        'email' => 'nadia@example.test',
    ]);
    $user->email_verified_at = now();

    $profile = new MemberProfile([
        'username' => 'nadia_aulia',
        'phone_whatsapp' => '+6281234567890',
        'province_id' => 32,
        'city_id' => 3273,
        'university_choice' => EducationChoice::Catalog,
        'university_id' => 1,
        'major_choice' => EducationChoice::Other,
        'major_other' => 'Rekayasa Perangkat Lunak',
        'graduation_year' => 2025,
        'know_us_from' => 'social_media',
        'avatar_kind' => AvatarKind::PresetFemale,
    ]);
    $preference = new UserSeasonPreference(['season_id' => 1, 'selected_at' => now()]);

    $result = app(ProfileCompletionResolver::class)->resolve($user, $profile, $preference);

    expect($result->complete)->toBeTrue()
        ->and($result->percent)->toBe(100)
        ->and($result->missing)->toBe([]);
});

it('reports exact missing dimensions without treating a partial profile as complete', function () {
    $user = new User(['name' => 'Member Baru', 'email' => 'baru@example.test']);
    $user->email_verified_at = now();
    $profile = new MemberProfile;

    $result = app(ProfileCompletionResolver::class)->resolve($user, $profile, new UserSeasonPreference);

    expect($result->complete)->toBeFalse()
        ->and($result->percent)->toBe(16)
        ->and($result->missing)->toContain(
            'username',
            'phone_whatsapp',
            'province',
            'city',
            'university',
            'major',
            'graduation_year',
            'know_us_from',
            'active_season',
            'avatar',
        );
});

it('accepts explicit not-applicable education selections', function () {
    $resolver = app(ProfileCompletionResolver::class);
    $user = new User(['name' => 'Nadia', 'email' => 'nadia@example.test']);
    $user->email_verified_at = now();
    $profile = new MemberProfile([
        'username' => 'nadia',
        'phone_whatsapp' => '+6281234567890',
        'province_id' => 1,
        'city_id' => 1,
        'university_choice' => EducationChoice::NotApplicable,
        'major_choice' => EducationChoice::NotApplicable,
        'graduation_year' => 2026,
        'know_us_from' => 'friend',
        'avatar_kind' => AvatarKind::PresetMale,
    ]);
    $preference = new UserSeasonPreference(['season_id' => 1, 'selected_at' => now()]);

    expect($resolver->resolve($user, $profile, $preference)->complete)->toBeTrue();
});
