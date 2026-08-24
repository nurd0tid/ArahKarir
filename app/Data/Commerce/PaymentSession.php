<?php

namespace App\Data\Commerce;

final readonly class PaymentSession
{
    /** @param array<string, bool|int|string|null> $safeMetadata */
    public function __construct(public string $provider, public string $providerPaymentId, public string $checkoutReference, public array $safeMetadata = []) {}
}
