<?php

namespace App\Exceptions;

use App\Enums\EmailOtpFailure;
use RuntimeException;

class EmailOtpException extends RuntimeException
{
    public function __construct(
        public readonly EmailOtpFailure $reason,
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($reason->value);
    }
}
