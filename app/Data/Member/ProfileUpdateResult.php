<?php

namespace App\Data\Member;

use App\Models\MemberProfile;

final readonly class ProfileUpdateResult
{
    public function __construct(
        public MemberProfile $profile,
        public ProfileCompletionResult $completion,
    ) {}
}
