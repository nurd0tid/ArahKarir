<?php

namespace App\Actions\Commerce;

use App\Enums\EntitlementGrantStatus;
use App\Enums\SubscriptionStatus;
use App\Models\EntitlementGrant;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Commerce\CommerceAuditRecorder;
use App\Services\Commerce\EntitlementResolver;
use Illuminate\Support\Facades\DB;

final readonly class ExpireCommerceAccess
{
    public function __construct(
        private EntitlementResolver $entitlements,
        private CommerceAuditRecorder $audit,
    ) {}

    /** @return array{subscriptions: int, grants: int} */
    public function execute(): array
    {
        return DB::transaction(function (): array {
            $subscriptions = Subscription::query()
                ->where('status', SubscriptionStatus::Active)
                ->whereNotNull('ends_at')
                ->where('ends_at', '<=', now())
                ->lockForUpdate()
                ->get();
            $grants = EntitlementGrant::query()
                ->where('status', EntitlementGrantStatus::Active)
                ->whereNotNull('ends_at')
                ->where('ends_at', '<=', now())
                ->lockForUpdate()
                ->get();
            $userIds = [];

            foreach ($subscriptions as $subscription) {
                $subscription->forceFill(['status' => SubscriptionStatus::Expired])->save();
                $userIds[] = (int) $subscription->user_id;
                $this->audit->record(
                    'subscription.expired',
                    'subscription',
                    (string) $subscription->public_id,
                    old: ['status' => SubscriptionStatus::Active->value],
                    new: ['status' => SubscriptionStatus::Expired->value],
                );
            }

            foreach ($grants as $grant) {
                $grant->forceFill(['status' => EntitlementGrantStatus::Expired])->save();
                $userIds[] = (int) $grant->user_id;
                $this->audit->record(
                    'entitlement.expired',
                    'entitlement_grant',
                    (string) $grant->public_id,
                    old: ['status' => EntitlementGrantStatus::Active->value],
                    new: ['status' => EntitlementGrantStatus::Expired->value],
                );
            }

            $userIds = array_values(array_unique($userIds));
            DB::afterCommit(function () use ($userIds): void {
                User::query()->whereKey($userIds)->each(fn (User $user) => $this->entitlements->invalidate($user));
            });

            return ['subscriptions' => $subscriptions->count(), 'grants' => $grants->count()];
        }, 3);
    }
}
