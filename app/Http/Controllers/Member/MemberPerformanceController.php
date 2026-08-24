<?php

namespace App\Http\Controllers\Member;

use App\Enums\ExamKind;
use App\Enums\LeaderboardScopeType;
use App\Enums\RankingSeasonStatus;
use App\Http\Controllers\Controller;
use App\Models\RankingSeason;
use App\Models\Stage;
use App\Models\User;
use App\Services\Performance\MemberPerformanceAnalyticsService;
use App\Services\Ranking\LeaderboardQueryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class MemberPerformanceController extends Controller
{
    public function __invoke(Request $request, LeaderboardQueryService $leaderboard, MemberPerformanceAnalyticsService $analytics): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $season = RankingSeason::query()->where('status', RankingSeasonStatus::Active)->where('published', true)->where('starts_at', '<=', now())->where('ends_at', '>', now())->first();
        $stages = $season instanceof RankingSeason
            ? Stage::query()->where('season_id', $season->season_id)->orderBy('display_order')->get()
            : collect();
        $selectedStage = $stages->firstWhere('slug', $request->string('stage')->toString()) ?? $stages->first();
        $kind = ExamKind::tryFrom($request->string('kind', ExamKind::Tryout->value)->toString()) ?? ExamKind::Tryout;
        $ranking = $season instanceof RankingSeason
            ? $leaderboard->page(LeaderboardScopeType::Season, (int) $season->getKey(), $user, $request->string('search')->toString(), $request->integer('page', 1), 20)
            : ['items' => [], 'own' => null, 'pagination' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 20, 'total' => 0], 'last_updated_at' => null, 'source' => 'postgresql', 'realtime' => 'http_polling'];

        return view('member.performance.ranking', [
            'title' => 'Performaku', 'rankingSeason' => $season, 'ranking' => $ranking,
            'stages' => $stages, 'selectedStage' => $selectedStage, 'selectedKind' => $kind,
            'analytics' => $season instanceof RankingSeason ? $analytics->forMember($user, $season, $selectedStage, $kind) : $analytics->fromRows([]),
            'pollEndpoint' => $season instanceof RankingSeason ? route('api.v1.rankings.global.index') : null,
            'realtimeChannel' => $season instanceof RankingSeason ? 'leaderboard.season.'.$season->public_id : null,
        ]);
    }
}
