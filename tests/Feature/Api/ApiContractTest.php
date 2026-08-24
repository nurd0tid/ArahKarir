<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

beforeEach(function () {
    Route::middleware('api')->prefix('api/v1/contract-tests')->group(function (): void {
        Route::post('/validation', function (Request $request) {
            $request->validate([
                'email' => ['required', 'email'],
            ]);

            return response()->noContent();
        });

        Route::get('/unauthenticated', fn () => throw new AuthenticationException);
        Route::get('/forbidden', fn () => throw new AuthorizationException);
        Route::get('/not-found', fn () => throw new NotFoundHttpException);
        Route::get('/rate-limited', fn () => throw new TooManyRequestsHttpException(30));
        Route::get('/internal-error', fn () => throw new RuntimeException('sensitive internal detail'));
    });
});

test('success responses use the canonical envelope and preserve an approved request id', function () {
    $requestId = (string) Str::ulid();

    $response = $this->withHeader('X-Request-ID', $requestId)
        ->getJson('/api/v1/system/ping');

    $response
        ->assertOk()
        ->assertHeader('X-Request-ID', $requestId)
        ->assertExactJson([
            'success' => true,
            'code' => 'SYSTEM_OK',
            'message' => 'Layanan tersedia.',
            'data' => ['status' => 'ok'],
            'errors' => null,
            'meta' => [
                'request_id' => $requestId,
                'timestamp' => $response->json('meta.timestamp'),
            ],
        ]);

    expect($response->json('meta.timestamp'))->toBeString()->not->toBeEmpty();
});

test('unsafe incoming request ids are replaced consistently', function () {
    $response = $this->withHeader('X-Request-ID', '../../unsafe-value')
        ->getJson('/api/v1/system/ping');

    $requestId = $response->headers->get('X-Request-ID');

    expect($requestId)
        ->toBeString()
        ->toMatch('/^[0-9A-HJKMNP-TV-Z]{26}$/')
        ->not->toBe('../../unsafe-value')
        ->and($response->json('meta.request_id'))->toBe($requestId);
});

test('validation exceptions are mapped to the canonical 422 response', function () {
    $response = $this->postJson('/api/v1/contract-tests/validation', [
        'email' => 'not-an-email',
    ]);

    $response
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'VALIDATION_FAILED')
        ->assertJsonPath('message', 'Beberapa data belum valid.')
        ->assertJsonPath('data', null)
        ->assertJsonValidationErrors('email');

    expect($response->headers->get('X-Request-ID'))
        ->toBe($response->json('meta.request_id'));
});

test('common client exceptions map to stable status and codes', function (string $path, int $status, string $code) {
    $response = $this->getJson("/api/v1/contract-tests/{$path}");

    $response
        ->assertStatus($status)
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', $code)
        ->assertJsonPath('data', null)
        ->assertJsonPath('errors', null);

    expect($response->headers->get('X-Request-ID'))
        ->toBe($response->json('meta.request_id'));
})->with([
    'unauthenticated' => ['unauthenticated', 401, 'UNAUTHENTICATED'],
    'forbidden' => ['forbidden', 403, 'FORBIDDEN'],
    'not found' => ['not-found', 404, 'RESOURCE_NOT_FOUND'],
    'rate limited' => ['rate-limited', 429, 'RATE_LIMITED'],
]);

test('rate limit exceptions preserve the retry-after header', function () {
    $this->getJson('/api/v1/contract-tests/rate-limited')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After', '30');
});

test('unexpected exceptions return a safe 500 response without internal details', function () {
    $response = $this->getJson('/api/v1/contract-tests/internal-error');

    $response
        ->assertInternalServerError()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'INTERNAL_ERROR')
        ->assertJsonPath('message', 'Terjadi kendala pada server. Silakan coba kembali.')
        ->assertJsonPath('data', null)
        ->assertJsonPath('errors', null);

    expect($response->getContent())
        ->not->toContain('sensitive internal detail')
        ->not->toContain('RuntimeException')
        ->not->toContain(base_path());
});

test('completed requests are logged with safe structured context', function () {
    Log::spy();
    $requestId = (string) Str::ulid();

    $this->withHeader('X-Request-ID', $requestId)
        ->getJson('/api/v1/system/ping')
        ->assertOk();

    Log::shouldHaveReceived('info')
        ->once()
        ->withArgs(function (string $message, array $context) use ($requestId): bool {
            return $message === 'http.request.completed'
                && $context['request_id'] === $requestId
                && $context['code'] === 'SYSTEM_OK'
                && $context['http_status'] === 200
                && $context['route_name'] === 'api.v1.system.ping'
                && $context['method'] === 'GET'
                && is_float($context['duration_ms'])
                && ! array_key_exists('request_body', $context);
        });
});
