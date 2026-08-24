<?php

namespace App\Contracts\Commerce;

use App\Data\Commerce\PaymentSession;
use App\Data\Commerce\PaymentWebhookData;
use App\Models\Order;

interface PaymentGateway
{
    public function provider(): string;

    public function createPayment(Order $order): PaymentSession;

    public function verifyAndParseWebhook(string $rawBody, ?string $signature): PaymentWebhookData;
}
