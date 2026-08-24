<?php

use App\Enums\AvatarKind;
use App\Enums\RoleName;
use App\Models\City;
use App\Models\Major;
use App\Models\MediaAsset;
use App\Models\Province;
use App\Models\Season;
use App\Models\University;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ReferenceProfileDataSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

function memberProfileDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (memberProfileDatabaseTestsEnabled()) {
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(RbacSeeder::class);
        $this->seed(ReferenceProfileDataSeeder::class);
    }
});

/** @return array<string, mixed> */
function validMemberProfilePayload(array $overrides = []): array
{
    $province = Province::query()->whereHas('cities')->firstOrFail();
    $city = City::query()->whereBelongsTo($province)->firstOrFail();

    return array_merge([
        'name' => 'Nadia Aulia',
        'username' => 'nadia_aulia',
        'phone_whatsapp' => '081234567890',
        'province_id' => $province->public_id,
        'city_id' => $city->public_id,
        'university_choice' => 'catalog',
        'university_id' => University::query()->firstOrFail()->public_id,
        'major_choice' => 'catalog',
        'major_id' => Major::query()->firstOrFail()->public_id,
        'graduation_year' => 2025,
        'know_us_from' => 'social_media',
        'active_season_id' => Season::query()->where('status', 'active')->firstOrFail()->public_id,
        'avatar_kind' => 'preset_female',
    ], $overrides);
}

function verifiedProfileUser(array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'email_verified_at' => now(),
        'account_status' => 'active',
    ], $overrides));
    $user->assignRole(RoleName::Member->value);

    return $user;
}

it('allows the limited dashboard and catalog discovery until protected learning is requested', function () {
    $user = verifiedProfileUser();

    $this->actingAs($user)->get(route('member.dashboard'))
        ->assertOk()
        ->assertSee('Lengkapi data diri untuk mulai belajar');

    $this->actingAs($user)->get(route('member.learning.index'))
        ->assertOk()
        ->assertSee('Pilih tahap belajar')
        ->assertSee('Isi premium baru diminta setelah server menyetujui profil dan entitlement.');

    $this->actingAs($user)->getJson(route('member.learning.index'))
        ->assertOk();
})->skip(fn (): bool => ! memberProfileDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('persists all required fields and unlocks direct learning access', function () {
    $user = verifiedProfileUser();

    $this->actingAs($user)->put(route('member.profile.update'), validMemberProfilePayload())
        ->assertRedirect(route('member.profile.show'))
        ->assertSessionHas('toast_message', 'Profil lengkap dan siap digunakan.');

    $profile = $user->memberProfile()->firstOrFail();
    expect($profile->completion_percent)->toBe(100)
        ->and($profile->profile_completed_at)->not->toBeNull()
        ->and($profile->phone_whatsapp)->toBe('+6281234567890')
        ->and($profile->avatar_kind)->toBe(AvatarKind::PresetFemale);

    $this->actingAs($user)->get(route('member.learning.index'))->assertOk();
})->skip(fn (): bool => ! memberProfileDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('validates the city province relation and unique normalized username', function () {
    $user = verifiedProfileUser();
    $firstProvince = Province::query()->whereHas('cities')->firstOrFail();
    $otherCity = City::query()->where('province_id', '!=', $firstProvince->getKey())->firstOrFail();

    $this->actingAs($user)->from(route('member.profile.show'))->put(
        route('member.profile.update'),
        validMemberProfilePayload([
            'province_id' => $firstProvince->public_id,
            'city_id' => $otherCity->public_id,
        ]),
    )->assertRedirect(route('member.profile.show'))->assertSessionHasErrors('city_id');

    $existing = verifiedProfileUser();
    $existing->memberProfile()->create(['username' => 'sudah_ada']);
    $this->actingAs($user)->from(route('member.profile.show'))->put(
        route('member.profile.update'),
        validMemberProfilePayload(['username' => 'SUDAH_ADA']),
    )->assertRedirect(route('member.profile.show'))->assertSessionHasErrors('username');
})->skip(fn (): bool => ! memberProfileDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('supports explicit other and not applicable education paths', function () {
    $user = verifiedProfileUser();

    $this->actingAs($user)->put(route('member.profile.update'), validMemberProfilePayload([
        'university_choice' => 'other',
        'university_id' => null,
        'university_other' => 'Politeknik Contoh',
        'major_choice' => 'not_applicable',
        'major_id' => null,
    ]))->assertRedirect(route('member.profile.show'));

    $profile = $user->memberProfile()->firstOrFail();
    expect($profile->completion_percent)->toBe(100)
        ->and($profile->university_other)->toBe('Politeknik Contoh')
        ->and($profile->major_id)->toBeNull();
})->skip(fn (): bool => ! memberProfileDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('lists only cities belonging to the requested active province with the API envelope', function () {
    $user = verifiedProfileUser();
    $province = Province::query()->whereHas('cities')->firstOrFail();
    $expectedCount = $province->cities()->where('is_active', true)->count();

    $this->actingAs($user)
        ->withHeader('X-Request-ID', '01K3M9T7QK0000000000000888')
        ->getJson(route('member.profile.reference.cities', $province->public_id))
        ->assertOk()
        ->assertHeader('X-Request-ID', '01K3M9T7QK0000000000000888')
        ->assertJsonPath('code', 'PROFILE_CITIES_LISTED')
        ->assertJsonCount($expectedCount, 'data.items')
        ->assertJsonPath('meta.request_id', '01K3M9T7QK0000000000000888');
})->skip(fn (): bool => ! memberProfileDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('stores only verified Cloudinary metadata for a member photo', function () {
    config()->set('services.cloudinary', [
        'cloud_name' => 'demo-cloud',
        'api_key' => 'demo-key',
        'api_secret' => 'demo-secret',
    ]);
    $signature = sha1('public_id=member-avatars/provider-id&version=123demo-secret');
    Http::fake([
        'api.cloudinary.com/*' => Http::response([
            'public_id' => 'member-avatars/provider-id',
            'version' => 123,
            'signature' => $signature,
            'format' => 'png',
            'resource_type' => 'image',
            'bytes' => 1024,
            'width' => 256,
            'height' => 256,
            'secure_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/temporary-provider-url.png',
        ]),
    ]);
    $user = verifiedProfileUser();

    $this->actingAs($user)->put(route('member.profile.update'), validMemberProfilePayload([
        'avatar_kind' => 'photo',
        'profile_photo' => UploadedFile::fake()->image('avatar.png', 256, 256)->size(512),
    ]))->assertRedirect(route('member.profile.show'));

    $asset = MediaAsset::query()->sole();
    expect($asset->cloudinary_public_id)->toBe('member-avatars/provider-id')
        ->and(json_encode($asset->getAttributes()))->not->toContain('secure_url', 'temporary-provider-url')
        ->and($user->memberProfile()->firstOrFail()->completion_percent)->toBe(100);
    Http::assertSentCount(1);
})->skip(fn (): bool => ! memberProfileDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('rejects an invalid provider signature and oversized profile photos', function () {
    config()->set('services.cloudinary', [
        'cloud_name' => 'demo-cloud',
        'api_key' => 'demo-key',
        'api_secret' => 'demo-secret',
    ]);
    Http::fake(['api.cloudinary.com/*' => Http::response([
        'public_id' => 'member-avatars/untrusted', 'version' => 1, 'signature' => 'invalid',
    ])]);
    $user = verifiedProfileUser();

    $this->actingAs($user)->from(route('member.profile.show'))->put(
        route('member.profile.update'),
        validMemberProfilePayload([
            'avatar_kind' => 'photo',
            'profile_photo' => UploadedFile::fake()->image('avatar.png', 256, 256),
        ]),
    )->assertRedirect(route('member.profile.show'))->assertSessionHasErrors('profile_photo');
    expect(MediaAsset::query()->count())->toBe(0);

    $this->actingAs($user)->from(route('member.profile.show'))->put(
        route('member.profile.update'),
        validMemberProfilePayload([
            'avatar_kind' => 'photo',
            'profile_photo' => UploadedFile::fake()->image('large.png', 256, 256)->size(2200),
        ]),
    )->assertRedirect(route('member.profile.show'))->assertSessionHasErrors('profile_photo');
})->skip(fn (): bool => ! memberProfileDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('keeps unverified and disabled members outside profile execution routes', function () {
    $unverified = verifiedProfileUser(['email_verified_at' => null]);
    $this->actingAs($unverified)->get(route('member.profile.show'))
        ->assertRedirect(route('verification.otp.show'));

    $disabled = verifiedProfileUser(['account_status' => 'disabled']);
    $this->actingAs($disabled)->get(route('member.profile.show'))->assertForbidden();
    $this->assertGuest();
})->skip(fn (): bool => ! memberProfileDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('seeds the canonical references idempotently', function () {
    $this->seed(ReferenceProfileDataSeeder::class);

    expect(Province::query()->count())->toBe(38)
        ->and(City::query()->count())->toBe(514)
        ->and(University::query()->count())->toBe(8)
        ->and(Major::query()->count())->toBe(9)
        ->and(Season::query()->whereIn('code', ['PCPM-40', 'PCPM-41'])->count())->toBe(2);
})->skip(fn (): bool => ! memberProfileDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
