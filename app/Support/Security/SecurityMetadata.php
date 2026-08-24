<?php

namespace App\Support\Security;

use Illuminate\Support\Str;

class SecurityMetadata
{
    public function hash(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return hash_hmac('sha256', Str::limit($value, 1000, ''), (string) config('app.key'));
    }

    public function hashRequired(string $value): string
    {
        return hash_hmac('sha256', Str::limit($value, 1000, ''), (string) config('app.key'));
    }
}
