<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use JsonException;

class TemporaryRegistrationToken
{
    public function issue(User $user): string
    {
        return Crypt::encryptString(json_encode([
            'user_public_id' => $user->public_id,
            'expires_at' => now()->addMinutes(30)->getTimestamp(),
        ], JSON_THROW_ON_ERROR));
    }

    public function resolve(string $token): ?User
    {
        try {
            $payload = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return null;
        }

        if (! is_array($payload)
            || ! is_string($payload['user_public_id'] ?? null)
            || ! is_int($payload['expires_at'] ?? null)
            || $payload['expires_at'] <= now()->getTimestamp()) {
            return null;
        }

        return User::query()->where('public_id', $payload['user_public_id'])->first();
    }
}
