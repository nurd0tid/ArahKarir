<?php

namespace App\Exceptions;

use RuntimeException;

final class ExamAttemptException extends RuntimeException
{
    /** @param array<string, mixed>|null $safeData */
    public function __construct(public readonly string $errorCode, string $message, public readonly int $httpStatus, public readonly ?array $safeData = null)
    {
        parent::__construct($message);
    }
}
