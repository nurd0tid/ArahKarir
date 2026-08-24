<?php

namespace App\Actions\Commerce;

use App\Enums\EntitlementGrantStatus;
use App\Models\EntitlementGrant;
use App\Models\User;
use App\Services\Commerce\CommerceAuditRecorder;
use App\Services\Commerce\EntitlementResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final readonly class RevokeEntitlementGrant
{
    public function __construct(
        private EntitlementResolver $entitlements,
        private CommerceAuditRecorder $audit,
    ) {}

    public function execute(User $actor, EntitlementGrant $grant, string $reason): EntitlementGrant
    {
        if (! $actor->can('entitlements.manage')) {
            throw new AuthorizationException;
        }

        $reason = trim($reason);
        if (mb_strlen($reason) < 10) {
            throw new InvalidArgumentException('Entitlement revocation reason must contain at least 10 characters.');
        }

        return DB::transaction(function () use ($actor, $grant, $reason): EntitlementGrant {
            $locked = EntitlementGrant::query()->lockForUpdate()->findOrFail($grant->getKey());

            if ($locked->getRawOriginal('status') === EntitlementGrantStatus::Revoked->value) {
                return $locked;
            }

            $locked->forceFill([
                'status' => EntitlementGrantStatus::Revoked,
                'revoked_at' => now(),
            ])->save();
            $member = $locked->user()->firstOrFail();
            $this->audit->record(
                'entitlement.revoked',
                'entitlement_grant',
                (string) $locked->public_id,
                actor: $actor,
                old: ['status' => EntitlementGrantStatus::Active->value],
                new: ['status' => EntitlementGrantStatus::Revoked->value],
                reason: $reason,
            );
            DB::afterCommit(fn () => $this->entitlements->invalidate($member));

            return $locked;
        }, 3);
    }
}
