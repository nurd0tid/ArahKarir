<?php

namespace App\Exceptions;

use RuntimeException;

final class InvalidPaymentWebhookException extends RuntimeException
{
    public function __construct(string $message, public readonly int $httpStatus = 401)
    {
        parent::__construct($message);
    }
}
