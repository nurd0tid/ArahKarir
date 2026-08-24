<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Stage;
use App\Models\User;
use App\Services\Learning\LearningCatalogPresenter;
use App\Services\Media\ProfileAvatarUrlResolver;
use App\Services\Member\ProfileCompletionResolver;
use App\Services\Season\MemberSeasonContextResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class MemberStageController extends Controller
{
    public function __invoke(Request $request, Stage $stage, MemberSeasonContextResolver $seasons, ProfileCompletionResolver $profiles, ProfileAvatarUrlResolver $avatars, LearningCatalogPresenter $catalog): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $activeSeason = $seasons->resolve($user)->activeSeason;
        abort_unless($activeSeason !== null && (int) $stage->season_id === (int) $activeSeason->getKey(), 404);
        $profile = $user->memberProfile;
        $completion = $profiles->resolve($user, $profile, $user->seasonPreference);

        return view('member.learning.stage', [
            'title' => (string) $stage->name,
            'stage' => $stage,
            'resources' => $catalog->resources($user, $stage, $completion->complete),
            'user' => $user,
            'profile' => $profile,
            'completion' => $completion,
            'avatarUrl' => $avatars->resolve($profile),
        ]);
    }
}
