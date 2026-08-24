<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Gamification\MemberAccessTierResolver;
use App\Services\Gamification\MemberXpResolver;
use App\Services\Media\ProfileAvatarUrlResolver;
use App\Services\Member\ProfileCompletionResolver;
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
    ): View {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $profile = $user->memberProfile;
        $seasonPreference = $user->seasonPreference;

        return view('member.dashboard', [
            'user' => $user,
            'profile' => $profile,
            'completion' => $profiles->resolve($user, $profile, $seasonPreference),
            'avatarUrl' => $avatars->resolve($profile),
            'xp' => $xp->resolve($user, $seasonPreference?->season),
            'accessTier' => $accessTier->resolve($user),
            'title' => 'Dashboard Member',
        ]);
    }
}
