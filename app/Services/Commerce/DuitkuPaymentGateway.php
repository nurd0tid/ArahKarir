<?php

namespace App\Services\Commerce;

use App\Contracts\Commerce\PaymentGateway;
use App\Data\Commerce\PaymentSession;
use App\Data\Commerce\PaymentWebhookData;
use App\Exceptions\CommerceOperationException;
use App\Exceptions\InvalidPaymentWebhookException;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

final class DuitkuPaymentGateway implements PaymentGateway
{
    public function provider(): string
    {
        return 'duitku';
    }

    public function createPayment(Order $order): PaymentSession
    {
        $merchantCode = $this->requiredConfig('merchant_code');
        $apiKey = $this->requiredConfig('api_key');
        $callbackUrl = $this->requiredUrl('callback_url');
        $returnUrl = $this->requiredUrl('return_url');
        $paymentMethod = $this->requiredConfig('payment_method');

        if ($order->currency !== 'IDR' || (int) $order->total_minor <= 0 || (int) $order->total_minor % 100 !== 0) {
            throw new CommerceOperationException('PAYMENT_AMOUNT_UNSUPPORTED', 'Nominal pembayaran Duitku harus berupa Rupiah bulat.', 422);
        }

        $order->loadMissing(['user', 'items']);
        $user = $order->user;
        if (! $user instanceof User) {
            throw new CommerceOperationException('PAYMENT_CUSTOMER_INVALID', 'Data pelanggan pembayaran tidak tersedia.', 422);
        }

        $merchantOrderId = (string) $order->public_id;
        $paymentAmount = intdiv((int) $order->total_minor, 100);
        $signature = hash_hmac('sha256', $merchantCode.$merchantOrderId.$paymentAmount, $apiKey);
        $description = mb_substr('Paket '.(string) ($order->planSnapshot()['name'] ?? 'ArahKarier'), 0, 255);
        $customerName = mb_substr(trim((string) $user->name), 0, 20);

        $payload = [
            'merchantCode' => $merchantCode,
            'paymentAmount' => $paymentAmount,
            'paymentMethod' => $paymentMethod,
            'merchantOrderId' => $merchantOrderId,
            'productDetails' => $description,
            'email' => (string) $user->email,
            'merchantUserInfo' => (string) $user->public_id,
            'customerVaName' => $customerName !== '' ? $customerName : 'Member ArahKarier',
            'itemDetails' => $order->items->map(fn ($item): array => [
                'name' => mb_substr((string) $item->name_snapshot, 0, 255),
                'price' => intdiv((int) $item->unit_amount_minor, 100),
                'quantity' => (int) $item->quantity,
            ])->values()->all(),
            'callbackUrl' => $callbackUrl,
            'returnUrl' => $returnUrl,
            'signature' => $signature,
            'expiryPeriod' => max(5, min(60, (int) config('commerce.order_ttl_minutes', 60))),
        ];

        try {
            $response = Http::asJson()
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(max(5, (int) config('commerce.providers.duitku.timeout_seconds', 15)))
                ->post($this->inquiryUrl(), $payload);
        } catch (ConnectionException $exception) {
            report($exception);
            throw new CommerceOperationException('PAYMENT_PROVIDER_UNAVAILABLE', 'Duitku belum dapat dihubungi. Coba lagi beberapa saat.', 503);
        }

        if (! $response->successful()) {
            throw new CommerceOperationException('PAYMENT_PROVIDER_REJECTED', 'Duitku menolak pembuatan sesi pembayaran.', 502);
        }

        try {
            $data = $response->json();
        } catch (Throwable) {
            $data = null;
        }

        $reference = is_array($data) ? ($data['reference'] ?? null) : null;
        $paymentUrl = is_array($data) ? ($data['paymentUrl'] ?? null) : null;
        $statusCode = is_array($data) ? ($data['statusCode'] ?? null) : null;

        if ($statusCode !== '00' || ! is_string($reference) || $reference === '' || ! $this->isTrustedCheckoutUrl($paymentUrl)) {
            throw new CommerceOperationException('PAYMENT_PROVIDER_RESPONSE_INVALID', 'Respons sesi pembayaran Duitku tidak valid.', 502);
        }

        return new PaymentSession(
            'duitku',
            $merchantOrderId,
            $paymentUrl,
            ['duitku_reference' => mb_substr($reference, 0, 160), 'environment' => $this->environment()],
        );
    }

    public function verifyAndParseWebhook(string $rawBody, ?string $signature): PaymentWebhookData
    {
        parse_str($rawBody, $payload);

        $merchantCode = $payload['merchantCode'] ?? null;
        $amount = $payload['amount'] ?? null;
        $merchantOrderId = $payload['merchantOrderId'] ?? null;
        $resultCode = $payload['resultCode'] ?? null;
        $callbackSignature = $payload['signature'] ?? $signature;
        $reference = $payload['publisherOrderId'] ?? $payload['reference'] ?? null;

        if (! is_string($merchantCode) || ! is_string($amount) || ! ctype_digit($amount)
            || ! is_string($merchantOrderId) || $merchantOrderId === '' || mb_strlen($merchantOrderId) > 50
            || ! is_string($resultCode) || ! in_array($resultCode, ['00', '01'], true)
            || ! is_string($callbackSignature) || ! is_string($reference) || $reference === '') {
            throw new InvalidPaymentWebhookException('Webhook fields are invalid.');
        }

        if (! hash_equals($this->requiredConfigForWebhook('merchant_code'), $merchantCode)) {
            throw new InvalidPaymentWebhookException('Webhook merchant is invalid.');
        }

        $expected = hash_hmac('sha256', $merchantCode.$amount.$merchantOrderId, $this->requiredConfigForWebhook('api_key'));
        if (! hash_equals($expected, $callbackSignature)) {
            throw new InvalidPaymentWebhookException('Webhook signature is invalid.');
        }

        $amountRupiah = filter_var($amount, FILTER_VALIDATE_INT);
        if (! is_int($amountRupiah) || $amountRupiah < 0 || $amountRupiah > intdiv(PHP_INT_MAX, 100)) {
            throw new InvalidPaymentWebhookException('Webhook amount is invalid.');
        }

        return new PaymentWebhookData(
            mb_substr($reference.':'.$resultCode, 0, 180),
            $merchantOrderId,
            $resultCode === '00' ? 'paid' : 'failed',
            $amountRupiah * 100,
            'IDR',
        );
    }

    private function inquiryUrl(): string
    {
        return $this->environment() === 'production'
            ? 'https://passport.duitku.com/webapi/api/merchant/v2/inquiry'
            : 'https://sandbox.duitku.com/webapi/api/merchant/v2/inquiry';
    }

    private function environment(): string
    {
        $environment = (string) config('commerce.providers.duitku.environment', 'sandbox');

        return $environment === 'production' ? 'production' : 'sandbox';
    }

    private function requiredConfig(string $key): string
    {
        $value = config('commerce.providers.duitku.'.$key);
        if (! is_string($value) || trim($value) === '') {
            throw new CommerceOperationException('PAYMENT_PROVIDER_NOT_CONFIGURED', 'Konfigurasi Duitku belum lengkap.', 503);
        }

        return trim($value);
    }

    private function requiredConfigForWebhook(string $key): string
    {
        try {
            return $this->requiredConfig($key);
        } catch (CommerceOperationException) {
            throw new InvalidPaymentWebhookException('Payment provider is not configured.', 503);
        }
    }

    private function requiredUrl(string $key): string
    {
        $value = $this->requiredConfig($key);
        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            throw new CommerceOperationException('PAYMENT_PROVIDER_NOT_CONFIGURED', 'URL integrasi Duitku tidak valid.', 503);
        }

        return $value;
    }

    private function isTrustedCheckoutUrl(mixed $url): bool
    {
        if (! is_string($url) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            return false;
        }
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && ($host === 'duitku.com' || str_ends_with($host, '.duitku.com'));
    }
}
