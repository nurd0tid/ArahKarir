<?php

namespace App\Data\Member;

final readonly class ProfileCompletionResult
{
    /** @param array<int, string> $missing */
    public function __construct(
        public int $percent,
        public bool $complete,
        public array $missing,
    ) {}
}
