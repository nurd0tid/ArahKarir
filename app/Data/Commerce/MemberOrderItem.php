<?php

namespace App\Data\Commerce;

final readonly class MemberOrderItem
{
    public function __construct(
        public string $publicId,
        public string $planName,
        public string $amount,
        public string $status,
        public string $statusLabel,
        public string $statusTone,
        public string $createdAt,
        public ?string $paidAt,
        public ?string $paymentStatus,
        public bool $retryable,
    ) {}
}
