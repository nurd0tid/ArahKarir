<?php

namespace App\Exceptions;

use RuntimeException;

final class CommerceOperationException extends RuntimeException
{
    public function __construct(
        public readonly string $apiCode,
        string $message,
        public readonly int $httpStatus = 409,
    ) {
        parent::__construct($message);
    }
}
