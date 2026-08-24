<?php

namespace App\Services\Exam;

use App\Enums\ExamAccessMode;
use App\Models\ExamPublication;
use App\Models\User;
use App\Services\Commerce\EntitlementResolver;

final readonly class MemberExamAccessService
{
    public function __construct(private EntitlementResolver $entitlements) {}

    public function allowed(User $user, ExamPublication $publication): bool
    {
        if ($publication->access_mode === ExamAccessMode::Free) {
            return true;
        }

        $publication->loadMissing('requiredFeature');
        $key = $publication->requiredFeature?->key;

        return is_string($key) && $key !== '' && $this->entitlements->allows($user, $key);
    }
}
