<?php

use App\Data\Learning\LiveClassCard;

test('live class preview renders schedule lifecycle and entitlement CTA states', function () {
    $response = $this->get('/ui/member/live-classes');

    $response->assertOk()
        ->assertSee('data-event-state="scheduled"', false)
        ->assertSee('data-event-state="upcoming"', false)
        ->assertSee('data-event-state="live"', false)
        ->assertSee('data-event-state="ended"', false)
        ->assertSee('data-event-state="cancelled"', false)
        ->assertSee('data-access-state="join_open"', false)
        ->assertSee('data-access-state="locked_subscription"', false)
        ->assertSee('role="grid"', false)
        ->assertSee('Kalender Live Class')
        ->assertSee('Kelas Analisis Live')
        ->assertSee('Kelas Premium Terkunci')
        ->assertSee('Kelas Dibatalkan');
});

test('live class catalog and detail never contain provider secrets', function (string $path) {
    $response = $this->get($path)->assertOk();

    expect($response->getContent())
        ->not->toContain('zoom.us')
        ->not->toContain('zoom.example.test')
        ->not->toContain('join_url')
        ->not->toContain('passcode')
        ->not->toContain('provider_event_id');
})->with(['/ui/member/live-classes', '/ui/member/live-classes/detail']);

test('live class page provides loading empty and safe error states', function (string $path, string $copy) {
    $this->get($path)->assertOk()->assertSee($copy);
})->with([
    'loading' => ['/ui/member/live-classes-loading', 'Memuat kalender Live Class'],
    'empty' => ['/ui/member/live-classes-empty', 'Belum ada Live Class'],
    'error' => ['/ui/member/live-classes-error', 'Kalender belum dapat dimuat'],
]);

test('safe live class DTO exposes display metadata and internal CTA only', function () {
    $card = new LiveClassCard('class', 'Title', 'Summary', 'Tahap 2', 'Mentor', 'ZOOM', '28 Agu 2026 · 19.00 WIB', '21.00 WIB', 'upcoming', 'Upcoming', 'info', 'locked_subscription', 'Beli paket', '/member/packages');
    $safe = $card->toSafeArray();
    $json = json_encode($safe, JSON_THROW_ON_ERROR);

    expect($safe['cta']['url'])->toBe('/member/packages');
    expect($json)->toContain('locked_subscription')
        ->not->toContain('required_feature')->not->toContain('join_url')->not->toContain('passcode')->not->toContain('provider_event_id');
});

test('live class web and API routes are protected for anonymous visitors', function () {
    $this->get('/member/live-classes')->assertRedirect('/login');
    $this->getJson('/api/v1/live-classes')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    $this->postJson('/api/v1/live-classes/01K3M9T7QK0000000000000703/join')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
});
