<?php

use App\Models\LiveClass;
use App\Models\LiveClassAttendee;
use App\Models\LiveClassJoinEvent;
use App\Models\LiveClassSecret;
use App\Models\User;
use Database\Seeders\LiveClassDemoSeeder;
use Illuminate\Support\Facades\DB;

function liveClassDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (liveClassDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        config()->set('commerce.entitlement_cache_store', 'array');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(LiveClassDemoSeeder::class);
    }
});

it('seeds six lifecycle records idempotently and encrypts provider secrets', function () {
    $this->seed(LiveClassDemoSeeder::class);

    expect(LiveClass::query()->count())->toBe(6)->and(LiveClassSecret::query()->count())->toBe(6);
    $raw = (string) DB::table('live_class_secrets')->value('join_url_encrypted');
    expect($raw)->not->toContain('zoom.example.test')->not->toContain('demo-passcode');
})->skip(fn (): bool => ! liveClassDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('keeps raw Zoom data absent from free member list and detail', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $live = LiveClass::query()->where('title', 'Kelas Live')->firstOrFail();

    foreach ([route('api.v1.live-classes.index'), route('api.v1.live-classes.show', $live)] as $url) {
        $response = $this->actingAs($free)->getJson($url)->assertOk();
        expect($response->getContent())->not->toContain('zoom.example.test')->not->toContain('join_url')->not->toContain('passcode')->not->toContain('provider_event_id');
    }
    $this->actingAs($free)->get(route('member.live-classes.index'))->assertOk()->assertSee('Beli paket')->assertDontSee('zoom.example.test');
})->skip(fn (): bool => ! liveClassDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('returns exact join denial codes for entitlement window ended and cancelled', function () {
    $free = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $complete = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $live = LiveClass::query()->where('title', 'Kelas Live')->firstOrFail();
    $scheduled = LiveClass::query()->where('title', 'Kelas Terjadwal')->firstOrFail();
    $ended = LiveClass::query()->where('title', 'Kelas Berakhir')->firstOrFail();
    $cancelled = LiveClass::query()->where('title', 'Kelas Dibatalkan')->firstOrFail();

    $this->actingAs($free)->postJson(route('api.v1.live-classes.join', $live))->assertForbidden()->assertJsonPath('code', 'LIVE_CLASS_SUBSCRIPTION_REQUIRED');
    $this->actingAs($complete)->postJson(route('api.v1.live-classes.join', $scheduled))->assertStatus(409)->assertJsonPath('code', 'LIVE_CLASS_NOT_OPEN');
    $this->actingAs($complete)->postJson(route('api.v1.live-classes.join', $ended))->assertStatus(409)->assertJsonPath('code', 'LIVE_CLASS_ENDED');
    $this->actingAs($complete)->postJson(route('api.v1.live-classes.join', $cancelled))->assertStatus(409)->assertJsonPath('code', 'LIVE_CLASS_CANCELLED');
})->skip(fn (): bool => ! liveClassDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('issues only short lived internal URL then audits authorized provider redirect', function () {
    $complete = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $live = LiveClass::query()->where('title', 'Kelas Live')->firstOrFail();

    $grant = $this->actingAs($complete)->postJson(route('api.v1.live-classes.join', $live));
    $grant->assertOk()->assertJsonPath('code', 'LIVE_CLASS_JOIN_GRANTED');
    $internal = (string) $grant->json('data.redirect_url');
    expect($internal)->toStartWith('/member/live-classes/')->not->toContain('zoom.example.test');

    $this->actingAs($complete)->get($internal)->assertRedirect('https://zoom.example.test/j/4');
    expect(LiveClassJoinEvent::query()->count())->toBe(1)
        ->and(LiveClassAttendee::query()->where('user_id', $complete->getKey())->value('join_count'))->toBe(1);
})->skip(fn (): bool => ! liveClassDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('rate limits repeated API join grants with canonical code', function () {
    $complete = User::query()->where('email', 'member.complete@career.test')->firstOrFail();
    $live = LiveClass::query()->where('title', 'Kelas Live')->firstOrFail();

    foreach (range(1, 10) as $attempt) {
        $this->actingAs($complete)->postJson(route('api.v1.live-classes.join', $live))->assertOk();
    }
    $this->actingAs($complete)->postJson(route('api.v1.live-classes.join', $live))->assertTooManyRequests()->assertJsonPath('code', 'LIVE_CLASS_JOIN_RATE_LIMITED');
})->skip(fn (): bool => ! liveClassDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
