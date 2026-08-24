<?php

namespace App\Data\Commerce;

final readonly class WebhookProcessingResult
{
    public function __construct(public bool $duplicate, public string $status) {}
}
