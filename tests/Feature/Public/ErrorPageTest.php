<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    config()->set('app.debug', false);

    Route::get('/_testing/error/403', fn () => abort(403));
    Route::get('/_testing/error/419', fn () => abort(419));
    Route::get('/_testing/error/429', fn () => abort(429));
    Route::get('/_testing/error/500', fn () => throw new RuntimeException('internal-sensitive-marker'));
    Route::get('/_testing/error/503', fn () => abort(503));
});

it('renders safe branded Laravel error pages', function (string $path, int $status, string $message) {
    $this->get($path)
        ->assertStatus($status)
        ->assertSee($message)
        ->assertSee('name="robots" content="noindex,nofollow"', false)
        ->assertSee('href="'.url('/').'"', false)
        ->assertSee('href="'.url('/layanan-konsumen').'"', false)
        ->assertDontSee('@yield', false)
        ->assertDontSee('Stack trace')
        ->assertDontSee('vendor/laravel');
})->with([
    '403' => ['/_testing/error/403', 403, 'Akses tidak diizinkan'],
    '419' => ['/_testing/error/419', 419, 'Sesi atau formulir telah kedaluwarsa'],
    '429' => ['/_testing/error/429', 429, 'Terlalu banyak permintaan'],
]);

it('uses the branded 404 page for an unknown route', function () {
    $this->get('/route-yang-tidak-ada')
        ->assertNotFound()
        ->assertSee('Halaman tidak ditemukan')
        ->assertSee('name="robots" content="noindex,nofollow"', false)
        ->assertSee('href="'.url('/').'"', false)
        ->assertSee('href="'.url('/layanan-konsumen').'"', false)
        ->assertDontSee('@yield', false);
});

it('shows a safe generated request ID on Laravel 5xx pages', function (string $path, int $status) {
    $response = $this->withHeader('X-Request-ID', '<unsafe-id>')->get($path);

    $response
        ->assertStatus($status)
        ->assertSee('ID permintaan:')
        ->assertSee('href="'.url('/').'"', false)
        ->assertDontSee('@yield', false)
        ->assertDontSee('&lt;unsafe-id&gt;', false)
        ->assertDontSee('internal-sensitive-marker');

    expect($response->getContent())->toMatch('/ID permintaan:\s*[0-9A-HJKMNP-TV-Z]{26}/i');
})->with([
    '500' => ['/_testing/error/500', 500],
    '503' => ['/_testing/error/503', 503],
]);

it('ships self-contained static Nginx fallbacks', function (string $status) {
    $contents = file_get_contents(base_path("examples/nginx/errors/{$status}.html"));

    expect($contents)
        ->toBeString()
        ->toContain("<title>{$status}")
        ->toContain('name="robots" content="noindex,nofollow"')
        ->toContain('href="/layanan-konsumen"')
        ->not->toContain('/build/')
        ->not->toContain('<?php');
})->with(['502', '503', '504']);
