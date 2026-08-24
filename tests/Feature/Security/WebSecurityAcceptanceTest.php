<?php

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\URL;

it('adds browser security headers and HSTS only over HTTPS', function () {
    $http = $this->get('http://career-platform.test/');
    $http->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeaderMissing('Strict-Transport-Security');

    $policy = (string) $http->headers->get('Content-Security-Policy');
    expect($policy)->toContain("default-src 'self'", "object-src 'none'", "frame-ancestors 'self'", 'https://www.youtube-nocookie.com');

    $this->get('https://career-platform.test/')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

it('does not grant CORS access to an unconfigured origin', function () {
    config()->set('cors.allowed_origins', ['https://app.example.test']);

    $evil = $this->withHeaders(['Origin' => 'https://evil.example.test'])
        ->getJson('/api/v1/system/ping')
        ->assertOk();
    expect($evil->headers->get('Access-Control-Allow-Origin'))->toBe('https://app.example.test')->not->toBe('https://evil.example.test');

    $this->withHeaders(['Origin' => 'https://app.example.test'])
        ->getJson('/api/v1/system/ping')
        ->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', 'https://app.example.test')
        ->assertHeader('Access-Control-Allow-Credentials', 'true');
});

it('keeps production cookie and debug defaults explicit in the deployment template', function () {
    $template = file_get_contents(base_path('examples/env/.env.production.example'));

    expect($template)
        ->toContain('APP_DEBUG=false')
        ->toContain('SESSION_SECURE_COOKIE=true')
        ->toContain('SESSION_HTTP_ONLY=true')
        ->toContain('SESSION_SAME_SITE=lax')
        ->toContain('CORS_ALLOWED_ORIGINS=https://example.com');
});

it('forces secure generated URLs on an HTTPS staging deployment behind a flexible proxy', function () {
    $originalEnvironment = app()->environment();
    config()->set('app.url', 'https://demo.devb2b.com');

    try {
        app()->detectEnvironment(fn (): string => 'staging');
        (new AppServiceProvider(app()))->boot();

        expect(URL::to('/images/social-card.png'))
            ->toStartWith('https://')
            ->toEndWith('/images/social-card.png');
    } finally {
        URL::forceScheme(null);
        app()->detectEnvironment(fn (): string => $originalEnvironment);
    }
});
