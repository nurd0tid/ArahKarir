<?php

namespace App\Services\Learning;

use App\Data\Learning\LearningResourceCard;
use App\Data\Learning\StageCatalogItem;
use App\Enums\LearningResourceStatus;
use App\Enums\StageStatus;
use App\Models\LearningResource;
use App\Models\Season;
use App\Models\Stage;
use App\Models\User;
use App\Services\Commerce\EntitlementResolver;

final readonly class LearningCatalogPresenter
{
    public function __construct(private EntitlementResolver $entitlements, private MemberStageProgressionService $progressions) {}

    /** @return list<StageCatalogItem> */
    public function stages(User $user, Season $season): array
    {
        $stages = Stage::query()
            ->whereBelongsTo($season)
            ->where('status', StageStatus::Active)
            ->withCount(['resources' => fn ($query) => $query->whereIn('status', [LearningResourceStatus::Published, LearningResourceStatus::Upcoming])])
            ->orderBy('display_order')
            ->get();
        $snapshot = $this->progressions->snapshot($user, $season);

        return $stages
            ->map(function (Stage $stage, int $index) use ($snapshot): StageCatalogItem {
                $state = $snapshot->forStage((int) $stage->getKey(), $index === 0);

                return new StageCatalogItem(
                    (string) $stage->public_id,
                    (string) $stage->code,
                    (string) $stage->name,
                    (string) ($stage->intro ?: 'Jelajahi modul belajar pada tahap ini.'),
                    (int) $stage->resources_count,
                    route('member.learning.stages.show', $stage),
                    $state['status'],
                    $state['label'],
                    $state['tone'],
                    $state['best_score'],
                );
            })
            ->all();
    }

    /** @return list<LearningResourceCard> */
    public function resources(User $user, Stage $stage, bool $profileComplete): array
    {
        return LearningResource::query()
            ->whereBelongsTo($stage)
            ->whereIn('status', [LearningResourceStatus::Published, LearningResourceStatus::Upcoming])
            ->with('requiredFeature')
            ->orderBy('display_order')
            ->get()
            ->map(fn (LearningResource $resource): LearningResourceCard => $this->card($user, $resource, $profileComplete))
            ->all();
    }

    public function allowed(User $user, LearningResource $resource): bool
    {
        if ((bool) $resource->is_free) {
            return true;
        }

        $feature = $resource->requiredFeature;

        return $feature !== null && $this->entitlements->allows($user, (string) $feature->key);
    }

    private function card(User $user, LearningResource $resource, bool $profileComplete): LearningResourceCard
    {
        $type = $resource->typeValue();
        $status = $resource->statusValue();
        $allowed = $this->allowed($user, $resource);
        $state = match (true) {
            $status === LearningResourceStatus::Upcoming => 'upcoming',
            ! $profileComplete => 'locked_profile',
            (bool) $resource->is_free => 'available_free',
            $allowed => 'available_premium',
            default => 'locked_subscription',
        };
        [$statusLabel, $tone, $ctaLabel, $ctaUrl] = match ($state) {
            'upcoming' => ['Terjadwal', 'info', 'Lihat jadwal', null],
            'locked_profile' => ['Profil belum lengkap', 'warning', 'Lengkapi profil', route('member.profile.show')],
            'available_free' => ['Gratis', 'success', 'Buka '.$type->label(), route('member.learning.resources.show', $resource)],
            'available_premium' => ['Termasuk paket', 'success', 'Buka '.$type->label(), route('member.learning.resources.show', $resource)],
            default => ['Paket diperlukan', 'neutral', 'Beli paket', route('member.packages.index')],
        };
        $metadata = $resource->safeMetadata();
        $badges = is_array($metadata['badges'] ?? null)
            ? collect($metadata['badges'])->filter(fn ($badge): bool => is_string($badge))->take(6)->values()->all()
            : [];

        return new LearningResourceCard(
            (string) $resource->public_id,
            $type->value,
            $type->label(),
            $type->icon(),
            (string) $resource->title,
            (string) $resource->summary,
            $state,
            $statusLabel,
            $tone,
            $ctaLabel,
            $ctaUrl,
            is_string($metadata['count_label'] ?? null) ? $metadata['count_label'] : null,
            is_string($metadata['xp_label'] ?? null) ? $metadata['xp_label'] : null,
            is_string($metadata['schedule_label'] ?? null) ? $metadata['schedule_label'] : null,
            $badges,
        );
    }
}
