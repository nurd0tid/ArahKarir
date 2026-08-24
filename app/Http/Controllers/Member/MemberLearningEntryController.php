<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Learning\LearningCatalogPresenter;
use App\Services\Learning\MemberStageProgressionService;
use App\Services\Season\MemberSeasonContextResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class MemberLearningEntryController extends Controller
{
    public function __invoke(Request $request, MemberSeasonContextResolver $seasons, LearningCatalogPresenter $catalog, MemberStageProgressionService $progressions): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $season = $seasons->resolve($user)->activeSeason;

        return view('member.learning-entry', [
            'title' => 'Katalog Belajar',
            'season' => $season,
            'stages' => $season === null ? [] : $catalog->stages($user, $season),
            'stageProgression' => $season === null ? null : $progressions->snapshot($user, $season),
        ]);
    }
}
