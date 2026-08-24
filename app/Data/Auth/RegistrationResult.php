<?php

namespace App\Data\Auth;

use App\Models\User;

final readonly class RegistrationResult
{
    public function __construct(
        public User $user,
        public bool $otpQueued,
    ) {}
}
