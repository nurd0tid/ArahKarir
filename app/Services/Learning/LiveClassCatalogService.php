<?php

namespace App\Services\Learning;

use App\Data\Learning\LiveClassCard;
use App\Enums\LiveClassState;
use App\Enums\LiveClassStatus;
use App\Models\LiveClass;
use App\Models\Season;
use App\Models\User;
use App\Services\Commerce\EntitlementResolver;

final readonly class LiveClassCatalogService
{
    public function __construct(private LiveClassStateResolver $states, private EntitlementResolver $entitlements) {}

    /** @return list<LiveClassCard> */
    public function classes(User $user, Season $season): array
    {
        return LiveClass::query()->whereBelongsTo($season)
            ->whereIn('status', [LiveClassStatus::Scheduled, LiveClassStatus::Cancelled])
            ->with(['stage', 'mentor', 'requiredFeature'])
            ->orderBy('starts_at')->get()
            ->map(fn (LiveClass $liveClass): LiveClassCard => $this->card($user, $liveClass))->all();
    }

    public function card(User $user, LiveClass $liveClass): LiveClassCard
    {
        $state = $this->states->resolve($liveClass);
        $entitled = $this->entitled($user, $liveClass);
        $joinOpen = in_array($state, [LiveClassState::Upcoming, LiveClassState::Live], true)
            && now()->greaterThanOrEqualTo($liveClass->join_window_open_at)
            && now()->lessThan($liveClass->join_window_close_at);
        [$access, $cta, $url] = match (true) {
            $state === LiveClassState::Cancelled => ['cancelled', 'Dibatalkan', null],
            ! $entitled => ['locked_subscription', 'Beli paket', route('member.packages.index')],
            $state === LiveClassState::Ended => ['ended', 'Kelas berakhir', null],
            $joinOpen => ['join_open', 'Join Now', route('member.live-classes.join', $liveClass)],
            default => ['not_open', 'Belum dimulai', route('member.live-classes.show', $liveClass)],
        };
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        return new LiveClassCard(
            (string) $liveClass->public_id, (string) $liveClass->title, (string) $liveClass->description,
            (string) $liveClass->stage->name, $liveClass->mentor?->name, str($liveClass->provider)->upper()->toString(),
            $liveClass->starts_at->timezone($timezone)->translatedFormat('d M Y · H.i').' WIB',
            $liveClass->ends_at->timezone($timezone)->translatedFormat('H.i').' WIB',
            $state->value, $state->label(), $state->tone(), $access, $cta, $url,
            $liveClass->starts_at->toIso8601String(), $liveClass->ends_at->toIso8601String(),
            $liveClass->starts_at->timezone($timezone)->format('Y-m-d'),
        );
    }

    public function entitled(User $user, LiveClass $liveClass): bool
    {
        if ((bool) $liveClass->is_free) {
            return true;
        }

        return $liveClass->requiredFeature !== null
            && $this->entitlements->allows($user, (string) $liveClass->requiredFeature->key);
    }
}
