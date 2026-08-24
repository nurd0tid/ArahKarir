<?php

namespace App\Services\Commerce;

use App\Contracts\Commerce\PaymentGateway;
use App\Data\Commerce\PaymentSession;
use App\Data\Commerce\PaymentWebhookData;
use App\Exceptions\InvalidPaymentWebhookException;
use App\Models\Order;
use JsonException;

final class SandboxPaymentGateway implements PaymentGateway
{
    public function provider(): string
    {
        return 'sandbox';
    }

    public function createPayment(Order $order): PaymentSession
    {
        $providerPaymentId = 'sbx_'.$order->public_id;

        return new PaymentSession('sandbox', $providerPaymentId, 'sandbox://checkout/'.$providerPaymentId, ['mode' => 'sandbox']);
    }

    public function verifyAndParseWebhook(string $rawBody, ?string $signature): PaymentWebhookData
    {
        $secret = config('commerce.providers.sandbox.webhook_secret');
        if (! is_string($secret) || $secret === '' || ! is_string($signature) || ! hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature)) {
            throw new InvalidPaymentWebhookException('Webhook signature is invalid.');
        }
        try {
            $payload = json_decode($rawBody, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidPaymentWebhookException('Webhook payload is invalid.');
        }
        if (! is_array($payload) || ! is_string($payload['event_id'] ?? null) || ! is_string($payload['payment_id'] ?? null) || ! is_string($payload['status'] ?? null) || ! is_int($payload['amount_minor'] ?? null) || ! is_string($payload['currency'] ?? null)) {
            throw new InvalidPaymentWebhookException('Webhook fields are invalid.');
        }
        if (trim($payload['event_id']) === '' || mb_strlen($payload['event_id']) > 180 || trim($payload['payment_id']) === '' || mb_strlen($payload['payment_id']) > 160 || ! preg_match('/^[A-Za-z]{3}$/', $payload['currency'])) {
            throw new InvalidPaymentWebhookException('Webhook field format is invalid.');
        }
        if (! in_array($payload['status'], ['paid', 'failed', 'expired'], true) || $payload['amount_minor'] < 0) {
            throw new InvalidPaymentWebhookException('Webhook state is invalid.');
        }

        return new PaymentWebhookData($payload['event_id'], $payload['payment_id'], $payload['status'], $payload['amount_minor'], strtoupper($payload['currency']));
    }
}
