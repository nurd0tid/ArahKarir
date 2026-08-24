<?php

namespace App\Services\Gamification;

use App\Enums\SubscriptionStatus;
use App\Models\User;

final readonly class MemberAccessTierResolver
{
    public function resolve(User $user): string
    {
        $paid = $user->subscriptions()
            ->where('status', SubscriptionStatus::Active)
            ->where('starts_at', '<=', now())
            ->where(fn ($period) => $period->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->exists();

        return $paid ? 'paid' : 'free';
    }
}
