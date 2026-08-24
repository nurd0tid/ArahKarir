<?php

use App\Exceptions\CommerceOperationException;
use App\Exceptions\InvalidPaymentWebhookException;
use App\Models\Order;
use App\Services\Commerce\SandboxPaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware('api')->get('/api/v1/commerce-contract/business-error', function (Request $request) {
        throw new CommerceOperationException('PLAN_UNAVAILABLE', 'Paket tidak tersedia.');
    });
});

test('sandbox adapter creates an opaque local checkout reference', function () {
    $order = new Order;
    $order->forceFill(['public_id' => '01K3M9T7QK0000000000000400']);

    $session = app(SandboxPaymentGateway::class)->createPayment($order);

    expect($session->provider)->toBe('sandbox')
        ->and($session->providerPaymentId)->toBe('sbx_01K3M9T7QK0000000000000400')
        ->and($session->checkoutReference)->toBe('sandbox://checkout/sbx_01K3M9T7QK0000000000000400')
        ->and($session->safeMetadata)->toBe(['mode' => 'sandbox']);
});

test('sandbox webhook verification accepts only signed canonical fields', function () {
    config()->set('commerce.providers.sandbox.webhook_secret', 'commerce-contract-secret');
    $body = json_encode([
        'event_id' => 'evt_001',
        'payment_id' => 'sbx_01K3M9T7QK0000000000000400',
        'status' => 'paid',
        'amount_minor' => 29900000,
        'currency' => 'idr',
    ], JSON_THROW_ON_ERROR);
    $signature = hash_hmac('sha256', $body, 'commerce-contract-secret');

    $data = app(SandboxPaymentGateway::class)->verifyAndParseWebhook($body, $signature);

    expect($data->eventId)->toBe('evt_001')
        ->and($data->providerPaymentId)->toBe('sbx_01K3M9T7QK0000000000000400')
        ->and($data->status)->toBe('paid')
        ->and($data->amountMinor)->toBe(29900000)
        ->and($data->currency)->toBe('IDR');
});

test('sandbox webhook rejects invalid signature payload and state', function (string $body, ?string $signature) {
    config()->set('commerce.providers.sandbox.webhook_secret', 'commerce-contract-secret');

    expect(fn () => app(SandboxPaymentGateway::class)->verifyAndParseWebhook($body, $signature))
        ->toThrow(InvalidPaymentWebhookException::class);
})->with([
    'missing signature' => ['{}', null],
    'invalid signature' => ['{}', 'invalid'],
    'malformed json' => ['{', hash_hmac('sha256', '{', 'commerce-contract-secret')],
    'unsupported status' => [
        '{"event_id":"evt_2","payment_id":"pay_2","status":"refunded","amount_minor":1,"currency":"IDR"}',
        hash_hmac('sha256', '{"event_id":"evt_2","payment_id":"pay_2","status":"refunded","amount_minor":1,"currency":"IDR"}', 'commerce-contract-secret'),
    ],
]);

test('commerce business errors use their stable API code and request id', function () {
    $response = $this->getJson('/api/v1/commerce-contract/business-error');

    $response->assertConflict()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'PLAN_UNAVAILABLE')
        ->assertJsonPath('message', 'Paket tidak tersedia.')
        ->assertJsonPath('errors', null);

    expect($response->headers->get('X-Request-ID'))->toBe($response->json('meta.request_id'));
});

test('commerce member APIs reject unauthenticated requests with canonical envelope', function (string $method, string $uri) {
    $response = $this->json($method, $uri);

    $response->assertUnauthorized()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'UNAUTHENTICATED');
})->with([
    'create order' => ['POST', '/api/v1/orders'],
    'create payment' => ['POST', '/api/v1/orders/01K3M9T7QK0000000000000400/payment'],
    'entitlements' => ['GET', '/api/v1/entitlements'],
]);

test('payment webhook endpoint enforces its provider-facing rate limit', function () {
    for ($attempt = 1; $attempt <= 120; $attempt++) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.40'])
            ->postJson('/api/v1/webhooks/payments/sandbox', [])
            ->assertUnauthorized();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.40'])
        ->postJson('/api/v1/webhooks/payments/sandbox', [])
        ->assertTooManyRequests()
        ->assertJsonPath('code', 'RATE_LIMITED');
});
