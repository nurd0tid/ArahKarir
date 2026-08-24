<?php

namespace App\Data\Commerce;

final readonly class PaymentWebhookData
{
    public function __construct(public string $eventId, public string $providerPaymentId, public string $status, public int $amountMinor, public string $currency) {}
}
