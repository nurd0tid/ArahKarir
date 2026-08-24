<?php

namespace App\Enums;

enum EmailOtpFailure: string
{
    case AlreadyVerified = 'AUTH_EMAIL_ALREADY_VERIFIED';
    case Cooldown = 'AUTH_OTP_RESEND_COOLDOWN';
    case RateLimited = 'RATE_LIMIT_EXCEEDED';
    case Expired = 'AUTH_OTP_EXPIRED';
    case Invalid = 'AUTH_OTP_INVALID';
    case AttemptsExceeded = 'AUTH_OTP_ATTEMPTS_EXCEEDED';
}
