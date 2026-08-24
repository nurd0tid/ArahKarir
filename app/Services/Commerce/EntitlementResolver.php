<?php

namespace App\Services\Commerce;

use App\Contracts\Season\SeasonEntitlementChecker;
use App\Enums\EntitlementGrantStatus;
use App\Enums\SubscriptionStatus;
use App\Models\EntitlementGrant;
use App\Models\SubscriptionEntitlement;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class EntitlementResolver implements SeasonEntitlementChecker
{
    /** @return array<string, mixed> */
    public function resolve(User $user): array
    {
        try {
            return Cache::store((string) config('commerce.entitlement_cache_store', 'redis'))->remember(
                $this->key($user),
                (int) config('commerce.entitlement_cache_ttl_seconds', 120),
                fn (): array => $this->fromDatabase($user),
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->fromDatabase($user);
        }
    }

    public function allows(User $user, string $entitlementCode): bool
    {
        $value = $this->resolve($user)[$entitlementCode] ?? null;

        if (is_array($value) && array_key_exists('enabled', $value)) {
            return $value['enabled'] === true;
        }

        return $value !== null && $value !== false;
    }

    public function invalidate(User $user): void
    {
        try {
            Cache::store((string) config('commerce.entitlement_cache_store', 'redis'))->forget($this->key($user));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /** @return array<string, mixed> */
    private function fromDatabase(User $user): array
    {
        $subscriptionValues = SubscriptionEntitlement::query()
            ->whereHas('subscription', fn ($query) => $query->where('user_id', $user->getKey())->where('status', SubscriptionStatus::Active)->where('starts_at', '<=', now())->where(fn ($period) => $period->whereNull('ends_at')->orWhere('ends_at', '>', now())))
            ->get(['feature_key', 'value']);
        $grantValues = EntitlementGrant::query()->whereBelongsTo($user)->where('status', EntitlementGrantStatus::Active)->where('starts_at', '<=', now())->where(fn ($period) => $period->whereNull('ends_at')->orWhere('ends_at', '>', now()))->get(['feature_key', 'value']);
        $resolved = [];
        foreach ($subscriptionValues->concat($grantValues) as $entitlement) {
            $resolved[$entitlement->feature_key] = $entitlement->value;
        }
        ksort($resolved);

        return $resolved;
    }

    private function key(User $user): string
    {
        return 'app:v1:entitlement:user:'.$user->public_id;
    }
}
