<?php

namespace App\Http\Controllers\Api\V1\Ranking;

use App\Enums\LeaderboardScopeType;
use App\Enums\RankingSeasonStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ranking\LeaderboardIndexRequest;
use App\Http\Responses\ApiResponse;
use App\Models\ExamSet;
use App\Models\RankingSeason;
use App\Models\User;
use App\Services\Ranking\LeaderboardQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class LeaderboardController extends Controller
{
    public function exam(LeaderboardIndexRequest $request, ExamSet $exam, LeaderboardQueryService $leaderboard, ApiResponse $api): JsonResponse
    {
        $publication = $exam->currentPublication()->firstOrFail();

        return $this->response($request, $leaderboard->page(LeaderboardScopeType::Exam, (int) $publication->getKey(), $this->user($request), $request->validated('search'), (int) ($request->validated('page') ?? 1), (int) ($request->validated('limit') ?? 20)), $api);
    }

    public function global(LeaderboardIndexRequest $request, LeaderboardQueryService $leaderboard, ApiResponse $api): JsonResponse
    {
        $season = RankingSeason::query()->where('status', RankingSeasonStatus::Active)->where('published', true)->where('starts_at', '<=', now())->where('ends_at', '>', now())->firstOrFail();

        return $this->response($request, $leaderboard->page(LeaderboardScopeType::Season, (int) $season->getKey(), $this->user($request), $request->validated('search'), (int) ($request->validated('page') ?? 1), (int) ($request->validated('limit') ?? 20)), $api);
    }

    public function examMe(Request $request, ExamSet $exam, LeaderboardQueryService $leaderboard, ApiResponse $api): JsonResponse
    {
        $publication = $exam->currentPublication()->firstOrFail();
        $data = $leaderboard->page(LeaderboardScopeType::Exam, (int) $publication->getKey(), $this->user($request), null, 1, 5);

        return $api->success($request, 'RANKING_OWN_POSITION', 'Posisi ranking tersedia.', ['own' => $data['own'], 'last_updated_at' => $data['last_updated_at']]);
    }

    public function globalMe(Request $request, LeaderboardQueryService $leaderboard, ApiResponse $api): JsonResponse
    {
        $season = RankingSeason::query()->where('status', RankingSeasonStatus::Active)->where('published', true)->where('starts_at', '<=', now())->where('ends_at', '>', now())->firstOrFail();
        $data = $leaderboard->page(LeaderboardScopeType::Season, (int) $season->getKey(), $this->user($request), null, 1, 5);

        return $api->success($request, 'RANKING_OWN_POSITION', 'Posisi ranking tersedia.', ['own' => $data['own'], 'last_updated_at' => $data['last_updated_at']]);
    }

    /** @param array<string, mixed> $data */
    private function response(Request $request, array $data, ApiResponse $api): JsonResponse
    {
        $pagination = is_array($data['pagination'] ?? null) ? $data['pagination'] : [];
        unset($data['pagination']);

        return $api->success($request, 'RANKING_LISTED', 'Ranking tersedia.', $data, meta: ['pagination' => $pagination]);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
