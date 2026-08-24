<?php

namespace App\Exceptions;

use App\Enums\DeviceChallengeFailure;
use RuntimeException;

final class DeviceChallengeException extends RuntimeException
{
    public function __construct(public readonly DeviceChallengeFailure $reason)
    {
        parent::__construct($reason->value);
    }
}
