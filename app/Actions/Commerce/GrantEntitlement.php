<?php

namespace App\Actions\Commerce;

use App\Enums\EntitlementGrantStatus;
use App\Models\EntitlementGrant;
use App\Models\Feature;
use App\Models\User;
use App\Services\Commerce\CommerceAuditRecorder;
use App\Services\Commerce\EntitlementResolver;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final readonly class GrantEntitlement
{
    public function __construct(
        private EntitlementResolver $entitlements,
        private CommerceAuditRecorder $audit,
    ) {}

    /** @param array<string, mixed>|bool|int|string|null $value */
    public function execute(
        User $actor,
        User $member,
        string $featureKey,
        array|bool|int|string|null $value,
        CarbonInterface $startsAt,
        ?CarbonInterface $endsAt,
        string $reason,
    ): EntitlementGrant {
        if (! $actor->can('entitlements.manage')) {
            throw new AuthorizationException;
        }

        $reason = trim($reason);
        if (mb_strlen($reason) < 10) {
            throw new InvalidArgumentException('Entitlement grant reason must contain at least 10 characters.');
        }
        if ($endsAt !== null && $endsAt->lte($startsAt)) {
            throw new InvalidArgumentException('Entitlement grant end must be after its start.');
        }

        return DB::transaction(function () use ($actor, $member, $featureKey, $value, $startsAt, $endsAt, $reason): EntitlementGrant {
            User::query()->whereKey($member->getKey())->lockForUpdate()->firstOrFail();
            Feature::query()->where('key', $featureKey)->where('status', 'active')->firstOrFail();

            $grant = new EntitlementGrant([
                'feature_key' => $featureKey,
                'value' => $value,
                'status' => EntitlementGrantStatus::Active,
                'source' => 'admin',
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'reason' => $reason,
            ]);
            $grant->user()->associate($member);
            $grant->grantor()->associate($actor);
            $grant->save();

            $this->audit->record(
                'entitlement.granted',
                'entitlement_grant',
                (string) $grant->public_id,
                actor: $actor,
                new: [
                    'member_public_id' => $member->public_id,
                    'feature_key' => $featureKey,
                    'starts_at' => $startsAt->toIso8601String(),
                    'ends_at' => $endsAt?->toIso8601String(),
                ],
                reason: $reason,
            );
            DB::afterCommit(fn () => $this->entitlements->invalidate($member));

            return $grant;
        }, 3);
    }
}
