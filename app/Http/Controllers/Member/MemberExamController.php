<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ExamPublication;
use App\Models\ExamSet;
use App\Models\Season;
use App\Models\User;
use App\Services\Exam\MemberExamAccessService;
use App\Services\Exam\MemberExamCatalog;
use App\Services\Season\MemberSeasonContextResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class MemberExamController extends Controller
{
    public function index(Request $request, MemberSeasonContextResolver $seasons, MemberExamCatalog $catalog): View
    {
        [$user, $season] = $this->context($request, $seasons);

        return view('member.exams.index', ['title' => 'Tryout & Booster', 'exams' => $catalog->cards($user, $season)]);
    }

    public function show(Request $request, ExamSet $exam, MemberSeasonContextResolver $seasons, MemberExamCatalog $catalog, MemberExamAccessService $access): View|RedirectResponse
    {
        [$user, $season] = $this->context($request, $seasons);
        $exam->loadMissing(['currentPublication.requiredFeature']);
        $publication = $exam->currentPublication;
        abort_unless($publication instanceof ExamPublication && (int) $publication->season_id === (int) $season->getKey(), 404);

        if (! $access->allowed($user, $publication)) {
            return to_route('member.packages.index')->with('toast_message', 'Paket yang sesuai diperlukan untuk menjalankan tryout ini.');
        }

        $detail = $catalog->detail($user, $exam);
        abort_if($detail === null, 404);

        return view('member.exams.show', ['title' => $detail->title, 'exam' => $detail]);
    }

    /** @return array{User, Season} */
    private function context(Request $request, MemberSeasonContextResolver $seasons): array
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $season = $seasons->resolve($user)->activeSeason;
        abort_if($season === null, 404);

        return [$user, $season];
    }
}
