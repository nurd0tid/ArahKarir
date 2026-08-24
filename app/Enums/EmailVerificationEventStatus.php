<?php

namespace App\Enums;

enum EmailVerificationEventStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Verified = 'verified';
    case Invalidated = 'invalidated';
    case AttemptsExceeded = 'attempts_exceeded';
    case DeliveryFailed = 'delivery_failed';
}
