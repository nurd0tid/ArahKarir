<?php

namespace App\Services\Learning;

use App\Data\Learning\LearningGroupItem;
use App\Enums\LearningContentStatus;
use App\Models\LearningGroup;
use App\Models\Season;
use App\Models\User;
use App\Services\Commerce\EntitlementResolver;

final readonly class LearningGroupAccessService
{
    public function __construct(private EntitlementResolver $entitlements) {}

    /** @return list<LearningGroupItem> */
    public function groups(User $user, Season $season): array
    {
        return LearningGroup::query()
            ->whereBelongsTo($season)
            ->where('status', LearningContentStatus::Published)
            ->with('requiredFeature')
            ->orderBy('display_order')
            ->get()
            ->map(fn (LearningGroup $group): LearningGroupItem => $this->item($user, $group))
            ->all();
    }

    public function allowed(User $user, LearningGroup $group): bool
    {
        if ((bool) $group->is_free) {
            return true;
        }

        return $group->requiredFeature !== null
            && $this->entitlements->allows($user, (string) $group->requiredFeature->key);
    }

    private function item(User $user, LearningGroup $group): LearningGroupItem
    {
        $allowed = $this->allowed($user, $group);
        $provider = $group->providerValue();

        return new LearningGroupItem(
            (string) $group->public_id,
            $provider->value,
            $provider->label(),
            (string) $group->name,
            (string) $group->summary,
            $allowed ? ((bool) $group->is_free ? 'available_free' : 'available_premium') : 'locked_subscription',
            $allowed ? ((bool) $group->is_free ? 'Gratis' : 'Premium') : 'Paket diperlukan',
            $allowed ? 'success' : 'neutral',
            $allowed ? 'Gabung' : 'Lihat paket',
            $allowed ? route('member.groups.join', $group) : null,
        );
    }
}
