<?php

return [
    'ttl_seconds' => (int) env('AUTH_OTP_TTL_SECONDS', 600),
    'max_attempts' => (int) env('AUTH_OTP_MAX_ATTEMPTS', 5),
    'resend_cooldown_seconds' => (int) env('AUTH_OTP_RESEND_COOLDOWN_SECONDS', 60),
    'resend_limit_per_hour' => (int) env('AUTH_OTP_RESEND_LIMIT_PER_HOUR', 5),
    'queue' => env('AUTH_OTP_QUEUE', 'critical-mail'),
    'pepper' => env('AUTH_OTP_PEPPER', config('app.key')),
];
