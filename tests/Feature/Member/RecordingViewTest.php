<?php

use App\Contracts\Media\ProtectedVideoUrlGenerator;
use App\Services\Media\CloudinaryProtectedVideoUrlGenerator;
use App\Services\Media\YouTubeEmbedUrl;

test('recording catalog renders published processing free and locked states', function () {
    $this->get('/ui/member/recordings')->assertOk()
        ->assertSee('data-status="published"', false)->assertSee('data-status="processing"', false)
        ->assertSee('data-access-state="available_free"', false)->assertSee('data-access-state="locked_subscription"', false)
        ->assertSee('Tonton rekaman')->assertSee('Beli paket')->assertSee('Sedang diproses');
});

test('recording player uses responsive privacy enhanced allowlisted youtube iframe', function () {
    $response = $this->get('/ui/member/recordings/detail')->assertOk()->assertSee('aspect-video', false)->assertSee('data-recording-player', false)->assertSee('data-progress-enabled', false);
    expect($response->getContent())->toContain('https://www.youtube-nocookie.com/embed/M7lc1UVf-VE?rel=0')->not->toContain('<iframe src="javascript:');
});

test('youtube embed builder accepts only provider ids', function () {
    $builder = app(YouTubeEmbedUrl::class);
    expect($builder->forVideoId('M7lc1UVf-VE'))->toBe('https://www.youtube-nocookie.com/embed/M7lc1UVf-VE?rel=0');
    expect(fn () => $builder->forVideoId('https://evil.test/embed'))->toThrow(InvalidArgumentException::class);
});

test('protected video generator uses the configured Cloudinary boundary', function () {
    expect(app(ProtectedVideoUrlGenerator::class))->toBeInstanceOf(CloudinaryProtectedVideoUrlGenerator::class);
});

test('recordings provide loading empty and safe error states', function (string $path, string $copy) {
    $this->get($path)->assertOk()->assertSee($copy);
})->with([
    'loading' => ['/ui/member/recordings-loading', 'Memuat rekaman 1'],
    'empty' => ['/ui/member/recordings-empty', 'Belum ada rekaman'],
    'error' => ['/ui/member/recordings-error', 'Rekaman belum dapat dimuat'],
]);

test('recording routes are protected from anonymous access', function () {
    $this->get('/member/recordings')->assertRedirect('/login');
    $this->postJson('/member/recordings/01K3M9T7QK0000000000000801/progress', ['position_seconds' => 10, 'watched_seconds' => 10, 'event' => 'progress'])->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
});
