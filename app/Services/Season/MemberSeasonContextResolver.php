<?php

namespace App\Services\Season;

use App\Data\Season\MemberSeasonContext;
use App\Data\Season\SeasonOption;
use App\Models\Season;
use App\Models\User;

final readonly class MemberSeasonContextResolver
{
    public function __construct(private SeasonAccessResolver $access) {}

    public function resolve(User $user): MemberSeasonContext
    {
        $preference = $user->seasonPreference()->with('season')->first();
        $seasons = Season::query()
            ->where('is_selectable', true)
            ->whereIn('status', ['upcoming', 'active', 'archived'])
            ->orderBy('display_order')
            ->orderByDesc('starts_at')
            ->get();
        $preferred = $preference?->season;
        $active = $preferred instanceof Season && $this->access->resolve($user, $preferred)->allowed
            ? $preferred
            : $seasons->first(fn (Season $season): bool => $season->is_default && $this->access->resolve($user, $season)->allowed);
        $active ??= $seasons->first(fn (Season $season): bool => $this->access->resolve($user, $season)->allowed);

        $options = $seasons->map(function (Season $season) use ($user, $active): SeasonOption {
            $decision = $this->access->resolve($user, $season);
            $period = $season->starts_at !== null && $season->ends_at !== null
                ? $season->starts_at->locale('id')->translatedFormat('d M Y').' – '.$season->ends_at->locale('id')->translatedFormat('d M Y')
                : null;

            return new SeasonOption(
                publicId: $season->public_id,
                name: $season->name,
                status: $season->status->value,
                statusLabel: $season->status->label(),
                period: $period,
                active: $active?->is($season) ?? false,
                allowed: $decision->allowed,
                premiumOnly: $season->requires_entitlement,
            );
        })->all();

        return new MemberSeasonContext($options, $active);
    }
}
