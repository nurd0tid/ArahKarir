<?php

use App\Enums\RoleName;
use App\Models\MediaAsset;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

function cloudinaryMediaDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

function cloudinaryMediaAdmin(string $email = 'media-admin@career.test'): User
{
    $admin = User::query()->forceCreate([
        'name' => 'Media Admin',
        'email' => $email,
        'password' => Hash::make('MediaAdmin#12345'),
        'email_verified_at' => now(),
        'account_status' => 'active',
    ]);
    $admin->assignRole(RoleName::Admin->value);

    return $admin;
}

beforeEach(function () {
    if (cloudinaryMediaDatabaseTestsEnabled()) {
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(RbacSeeder::class);
        config()->set('services.cloudinary', [
            'cloud_name' => 'demo-cloud',
            'api_key' => 'public-key',
            'api_secret' => 'server-only-secret',
        ]);
    }
});

it('issues a restricted signed upload and persists an uploading asset', function () {
    $admin = cloudinaryMediaAdmin();
    $response = $this->actingAs($admin)->postJson(route('api.v1.admin.media.uploads.signature'), [
        'purpose' => 'premium_video',
        'mime_type' => 'video/mp4',
        'bytes' => 4096,
        'original_filename' => 'kelas.mp4',
    ])->assertCreated()->assertJsonPath('code', 'MEDIA_UPLOAD_SIGNATURE_ISSUED');

    $payload = $response->json('data');
    expect($payload)->toBeArray()
        ->and($payload['upload_url'])->toBe('https://api.cloudinary.com/v1_1/demo-cloud/video/upload')
        ->and($payload['upload_parameters']['type'])->toBe('authenticated')
        ->and($payload['upload_parameters'])->toHaveKeys(['api_key', 'public_id', 'timestamp', 'signature'])
        ->and(json_encode($response->json()))->not->toContain('server-only-secret')
        ->and(MediaAsset::query()->where('public_id', $payload['asset_id'])->value('status'))->toBe('uploading');
})->skip(fn (): bool => ! cloudinaryMediaDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('finalizes from provider-inspected metadata and remains idempotent', function () {
    $admin = cloudinaryMediaAdmin();
    $signed = $this->actingAs($admin)->postJson(route('api.v1.admin.media.uploads.signature'), [
        'purpose' => 'premium_video',
        'mime_type' => 'video/mp4',
        'bytes' => 4096,
        'original_filename' => 'kelas.mp4',
    ])->json('data');
    $publicId = $signed['upload_parameters']['public_id'];
    $version = 123456;
    $signature = sha1("public_id={$publicId}&version={$version}server-only-secret");

    Http::fake(['api.cloudinary.com/v1_1/demo-cloud/resources/video/authenticated/*' => Http::response([
        'public_id' => $publicId,
        'resource_type' => 'video',
        'type' => 'authenticated',
        'format' => 'mp4',
        'mime_type' => 'video/mp4',
        'bytes' => 8192,
        'version' => $version,
        'width' => 1920,
        'height' => 1080,
        'duration' => 62.5,
        'etag' => 'provider-checksum',
    ])]);
    $finalizePayload = [
        'asset_id' => $signed['asset_id'],
        'public_id' => $publicId,
        'version' => $version,
        'signature' => $signature,
    ];

    $this->actingAs($admin)->postJson(route('api.v1.admin.media.uploads.finalize'), $finalizePayload)
        ->assertOk()->assertJsonPath('code', 'MEDIA_UPLOAD_FINALIZED')->assertJsonPath('data.status', 'ready')->assertJsonPath('data.bytes', 8192);
    $this->actingAs($admin)->postJson(route('api.v1.admin.media.uploads.finalize'), $finalizePayload)
        ->assertOk()->assertJsonPath('data.status', 'ready');

    $asset = MediaAsset::query()->where('public_id', $signed['asset_id'])->sole();
    expect($asset->bytes)->toBe(8192)
        ->and($asset->duration_seconds)->toBe(62.5)
        ->and($asset->checksum)->toBe('provider-checksum')
        ->and($asset->getAttributes())->not->toHaveKey('secure_url');
    Http::assertSentCount(1);
})->skip(fn (): bool => ! cloudinaryMediaDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('rejects forbidden callers invalid declarations and tampered finalize signatures', function () {
    $admin = cloudinaryMediaAdmin();
    $member = User::query()->forceCreate([
        'name' => 'Member', 'email' => 'media-member@career.test', 'password' => Hash::make('Member#12345'),
        'email_verified_at' => now(), 'account_status' => 'active',
    ]);
    $member->assignRole(RoleName::Member->value);

    $this->actingAs($member)->postJson(route('api.v1.admin.media.uploads.signature'), [
        'purpose' => 'premium_video', 'mime_type' => 'video/mp4', 'bytes' => 100, 'original_filename' => 'x.mp4',
    ])->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    $this->actingAs($admin)->postJson(route('api.v1.admin.media.uploads.signature'), [
        'purpose' => 'premium_video', 'mime_type' => 'text/html', 'bytes' => 100, 'original_filename' => 'x.html',
    ])->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_FAILED');

    $signed = $this->actingAs($admin)->postJson(route('api.v1.admin.media.uploads.signature'), [
        'purpose' => 'premium_video', 'mime_type' => 'video/mp4', 'bytes' => 100, 'original_filename' => 'x.mp4',
    ])->json('data');
    $this->actingAs($admin)->postJson(route('api.v1.admin.media.uploads.finalize'), [
        'asset_id' => $signed['asset_id'], 'public_id' => $signed['upload_parameters']['public_id'], 'version' => 123, 'signature' => str_repeat('0', 40),
    ])->assertUnprocessable()->assertJsonPath('code', 'MEDIA_UPLOAD_SIGNATURE_INVALID');
    expect(MediaAsset::query()->where('public_id', $signed['asset_id'])->value('status'))->toBe('uploading');
})->skip(fn (): bool => ! cloudinaryMediaDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
