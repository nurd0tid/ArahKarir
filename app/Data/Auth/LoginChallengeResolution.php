<?php

namespace App\Data\Auth;

use App\Models\User;

final readonly class LoginChallengeResolution
{
    public function __construct(
        public User $user,
        public bool $remember,
        public int $revokedCount,
        public ?string $previousDeviceLabel,
    ) {}
}
