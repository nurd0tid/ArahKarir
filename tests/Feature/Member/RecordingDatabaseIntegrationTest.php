<?php

use App\Models\User;
use App\Models\VideoLesson;
use App\Models\VideoProgress;
use Database\Seeders\RecordingDemoSeeder;

function recordingDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (recordingDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        config()->set('commerce.entitlement_cache_store', 'array');
        config()->set('services.cloudinary', ['cloud_name' => 'demo-cloud', 'api_key' => 'public-key', 'api_secret' => 'server-only-secret']);
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(RecordingDemoSeeder::class);
    }
});

it('seeds provider neutral recording lifecycle idempotently', function () {
    $this->seed(RecordingDemoSeeder::class);
    expect(VideoLesson::query()->count())->toBe(4)->and(VideoLesson::query()->where('status', 'processing')->count())->toBe(1)->and(VideoLesson::query()->where('provider', 'youtube')->value('provider_asset_id'))->toBe('M7lc1UVf-VE');
})->skip(fn (): bool => ! recordingDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('allows free youtube but redirects free member from premium recording', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $youtube = VideoLesson::query()->where('provider', 'youtube')->firstOrFail();
    $premium = VideoLesson::query()->where('provider', 'cloudinary')->where('status', 'published')->firstOrFail();
    $response = $this->actingAs($free)->get(route('member.recordings.show', $youtube))->assertOk()->assertSee('youtube-nocookie.com');
    expect((string) $response->headers->get('Content-Security-Policy'))->toContain("frame-src 'self' https://www.youtube-nocookie.com");
    $this->actingAs($free)->get(route('member.recordings.show', $premium))->assertRedirect(route('member.packages.index'));
})->skip(fn (): bool => ! recordingDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('authorizes premium protected path before issuing a short-lived signed provider URL', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $complete = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $premium = VideoLesson::query()->where('provider', 'cloudinary')->where('status', 'published')->firstOrFail();
    $this->actingAs($free)->get(route('member.recordings.access', $premium))->assertRedirect(route('member.packages.index'));
    $response = $this->actingAs($complete)->get(route('member.recordings.access', $premium))->assertRedirect();
    $location = (string) $response->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    expect($location)->toStartWith('https://api.cloudinary.com/v1_1/demo-cloud/video/download?')
        ->not->toContain('server-only-secret')
        ->and($query)->toHaveKeys(['public_id', 'type', 'expires_at', 'signature', 'api_key']);
})->skip(fn (): bool => ! recordingDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('durably upserts bounded progress and completion', function () {
    $complete = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $premium = VideoLesson::query()->where('provider', 'cloudinary')->where('status', 'published')->firstOrFail();
    $this->actingAs($complete)->postJson(route('member.recordings.progress', $premium), ['position_seconds' => 120, 'watched_seconds' => 100, 'event' => 'progress'])->assertOk()->assertJsonPath('code', 'VIDEO_PROGRESS_SAVED')->assertJsonPath('data.completed', false);
    $this->actingAs($complete)->postJson(route('member.recordings.progress', $premium), ['position_seconds' => 99999, 'watched_seconds' => 4200, 'event' => 'ended'])->assertUnprocessable();
    $this->actingAs($complete)->postJson(route('member.recordings.progress', $premium), ['position_seconds' => 4200, 'watched_seconds' => 4200, 'event' => 'ended'])->assertOk()->assertJsonPath('data.completed', true);
    expect(VideoProgress::query()->count())->toBe(1)->and(VideoProgress::query()->value('last_position_seconds'))->toBe(4200);
})->skip(fn (): bool => ! recordingDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
