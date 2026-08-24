<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Gamification\MemberAccessTierResolver;
use App\Services\Gamification\MemberXpResolver;
use App\Services\Learning\LearningCatalogPresenter;
use App\Services\Learning\LiveClassCatalogService;
use App\Services\Learning\MemberStageProgressionService;
use App\Services\Media\ProfileAvatarUrlResolver;
use App\Services\Member\ProfileCompletionResolver;
use App\Services\Season\MemberSeasonContextResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class MemberDashboardController extends Controller
{
    public function __invoke(
        Request $request,
        ProfileCompletionResolver $profiles,
        ProfileAvatarUrlResolver $avatars,
        MemberXpResolver $xp,
        MemberAccessTierResolver $accessTier,
        MemberSeasonContextResolver $seasons,
        LearningCatalogPresenter $catalog,
        MemberStageProgressionService $progressions,
        LiveClassCatalogService $liveClasses,
    ): View {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $profile = $user->memberProfile;
        $seasonPreference = $user->seasonPreference;
        $season = $seasons->resolve($user)->activeSeason;
        $stages = $season === null ? [] : $catalog->stages($user, $season);
        $stageProgression = $season === null ? null : $progressions->snapshot($user, $season);
        $nextLiveClass = $season === null ? null : collect($liveClasses->classes($user, $season))
            ->first(fn ($class): bool => in_array($class->state, ['scheduled', 'upcoming', 'live'], true));

        return view('member.dashboard', [
            'user' => $user,
            'profile' => $profile,
            'completion' => $profiles->resolve($user, $profile, $seasonPreference),
            'avatarUrl' => $avatars->resolve($profile),
            'xp' => $xp->resolve($user, $seasonPreference?->season),
            'accessTier' => $accessTier->resolve($user),
            'stages' => $stages,
            'stageProgression' => $stageProgression,
            'nextLiveClass' => $nextLiveClass,
            'title' => 'Dashboard Member',
        ]);
    }
}
