<?php

use App\Exceptions\InvalidPaymentWebhookException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Commerce\DuitkuPaymentGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config()->set('commerce.providers.duitku', [
        'merchant_code' => 'DTEST',
        'api_key' => 'duitku-test-key',
        'environment' => 'sandbox',
        'payment_method' => 'VC',
        'callback_url' => 'https://arahkarir.local/api/v1/builder/webhooks/payments',
        'return_url' => 'https://arahkarir.local/member/transactions',
        'timeout_seconds' => 10,
    ]);
});

test('duitku v2 gateway signs rupiah payload and exposes only safe session metadata', function (): void {
    Http::fake([
        'https://sandbox.duitku.com/webapi/api/merchant/v2/inquiry' => Http::response([
            'merchantCode' => 'DTEST',
            'reference' => 'DTEST-REFERENCE-01',
            'paymentUrl' => 'https://app-sandbox.duitku.com/redirect_checkout?reference=DTEST-REFERENCE-01',
            'statusCode' => '00',
            'statusMessage' => 'SUCCESS',
        ]),
    ]);

    $user = new User(['name' => 'Member Demo', 'email' => 'member@example.test']);
    $user->forceFill(['public_id' => '01K3M9T7QK0000000000000100']);
    $item = new OrderItem(['name_snapshot' => 'Paket Fokus', 'quantity' => 1, 'unit_amount_minor' => 29900000]);
    $order = new Order(['currency' => 'IDR', 'total_minor' => 29900000, 'plan_snapshot' => ['name' => 'Paket Fokus']]);
    $order->forceFill(['public_id' => '01K3M9T7QK0000000000000400']);
    $order->setRelation('user', $user);
    $order->setRelation('items', new Collection([$item]));

    $session = app(DuitkuPaymentGateway::class)->createPayment($order);

    expect($session->provider)->toBe('duitku')
        ->and($session->providerPaymentId)->toBe('01K3M9T7QK0000000000000400')
        ->and($session->checkoutReference)->toStartWith('https://app-sandbox.duitku.com/')
        ->and($session->safeMetadata)->toBe(['duitku_reference' => 'DTEST-REFERENCE-01', 'environment' => 'sandbox'])
        ->and(json_encode($session->safeMetadata))->not->toContain('duitku-test-key');

    Http::assertSent(function (Request $request): bool {
        $payload = $request->data();
        $expected = hash_hmac('sha256', 'DTEST01K3M9T7QK0000000000000400299000', 'duitku-test-key');

        return $request->url() === 'https://sandbox.duitku.com/webapi/api/merchant/v2/inquiry'
            && $payload['paymentAmount'] === 299000
            && $payload['merchantOrderId'] === '01K3M9T7QK0000000000000400'
            && $payload['callbackUrl'] === 'https://arahkarir.local/api/v1/builder/webhooks/payments'
            && hash_equals($expected, $payload['signature']);
    });
});

test('duitku callback requires hmac and maps rupiah amount into durable minor units', function (): void {
    $fields = [
        'merchantCode' => 'DTEST',
        'amount' => '299000',
        'merchantOrderId' => '01K3M9T7QK0000000000000400',
        'resultCode' => '00',
        'reference' => 'DTEST-REFERENCE-01',
        'publisherOrderId' => 'PUB-01',
    ];
    $fields['signature'] = hash_hmac('sha256', 'DTEST29900001K3M9T7QK0000000000000400', 'duitku-test-key');

    $data = app(DuitkuPaymentGateway::class)->verifyAndParseWebhook(http_build_query($fields), null);

    expect($data->eventId)->toBe('PUB-01:00')
        ->and($data->providerPaymentId)->toBe('01K3M9T7QK0000000000000400')
        ->and($data->status)->toBe('paid')
        ->and($data->amountMinor)->toBe(29900000)
        ->and($data->currency)->toBe('IDR');
});

test('duitku callback rejects a forged signature', function (): void {
    $body = http_build_query([
        'merchantCode' => 'DTEST',
        'amount' => '299000',
        'merchantOrderId' => '01K3M9T7QK0000000000000400',
        'resultCode' => '00',
        'reference' => 'DTEST-REFERENCE-01',
        'signature' => str_repeat('0', 64),
    ]);

    expect(fn () => app(DuitkuPaymentGateway::class)->verifyAndParseWebhook($body, null))
        ->toThrow(InvalidPaymentWebhookException::class);
});

test('versioned duitku callback route returns the api failure envelope', function (): void {
    config()->set('commerce.default_provider', 'duitku');

    $this->post('/api/v1/builder/webhooks/payments', [
        'merchantCode' => 'DTEST',
        'amount' => '299000',
        'merchantOrderId' => '01K3M9T7QK0000000000000400',
        'resultCode' => '00',
        'reference' => 'DTEST-REFERENCE-01',
        'signature' => str_repeat('0', 64),
    ], ['Accept' => 'application/json', 'X-Request-ID' => '01K3M9T7QK0000000000000R91'])
        ->assertStatus(401)
        ->assertHeader('X-Request-ID', '01K3M9T7QK0000000000000R91')
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'PAYMENT_WEBHOOK_INVALID')
        ->assertJsonPath('meta.request_id', '01K3M9T7QK0000000000000R91');
});
