<?php

namespace App\Actions\Ranking;

use App\Enums\ExamAttemptStatus;
use App\Enums\LeaderboardScopeType;
use App\Enums\RankingAttemptPolicy;
use App\Events\LeaderboardUpdated;
use App\Models\ExamAttempt;
use App\Models\ExamPublication;
use App\Models\LeaderboardEntry;
use App\Models\MemberProfile;
use App\Services\Ranking\LeaderboardHotStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final readonly class RebuildExamLeaderboard
{
    public function __construct(private LeaderboardHotStore $hotStore) {}

    public function execute(ExamPublication $publication): int
    {
        $policy = $publication->ranking_attempt_policy;
        if ($policy === RankingAttemptPolicy::None || ! $publication->ranking_eligible) {
            LeaderboardEntry::query()->where('scope_type', LeaderboardScopeType::Exam)->where('scope_id', $publication->getKey())->delete();

            return 0;
        }

        $generation = (string) Str::ulid();
        $count = DB::transaction(function () use ($publication, $policy, $generation): int {
            $query = ExamAttempt::query()
                ->with(['user.memberProfile'])
                ->where('exam_publication_id', $publication->getKey())
                ->whereIn('status', [ExamAttemptStatus::Submitted, ExamAttemptStatus::FinishedEarly, ExamAttemptStatus::AutoSubmitted])
                ->whereNull('invalidated_at')
                ->where('ranking_eligible_snapshot', true)
                ->where('scoring_version', $publication->scoring_version)
                ->whereNotNull('final_score')
                ->whereNotNull('submitted_at')
                ->whereHas('user', fn ($user) => $user->whereNull('ranking_excluded_at'))
                ->orderBy('user_id');
            $this->orderCandidates($query, $policy);

            $lastUserId = null;
            $count = 0;
            foreach ($query->lazy(500) as $attempt) {
                if ($lastUserId === $attempt->user_id) {
                    continue;
                }
                $lastUserId = $attempt->user_id;
                $user = $attempt->user;
                $profile = $user->memberProfile;
                $displayName = $profile instanceof MemberProfile && filled($profile->username) ? '@'.$profile->username : $user->name;
                LeaderboardEntry::query()->updateOrCreate(
                    ['scope_type' => LeaderboardScopeType::Exam, 'scope_id' => $publication->getKey(), 'user_id' => $user->getKey()],
                    ['exam_publication_id' => $publication->getKey(), 'ranking_season_id' => null, 'counted_attempt_id' => $attempt->getKey(), 'user_public_id_snapshot' => $user->public_id, 'display_name_snapshot' => $displayName, 'display_score' => $attempt->final_score, 'normalized_score' => $attempt->normalized_score, 'duration_ms' => $attempt->duration_ms ?? 0, 'completed_exams' => 1, 'average_normalized_score' => $attempt->normalized_score, 'rank_sort_key' => $attempt->normalized_score, 'reached_at' => $attempt->submitted_at, 'formula_version' => config('ranking.exam_formula_version'), 'generation_id' => $generation],
                );
                $count++;
            }

            LeaderboardEntry::query()->where('scope_type', LeaderboardScopeType::Exam)->where('scope_id', $publication->getKey())->where('generation_id', '!=', $generation)->delete();

            return $count;
        });

        $formula = (string) config('ranking.exam_formula_version');
        $this->hotStore->rebuild(LeaderboardScopeType::Exam, (int) $publication->getKey(), $publication->public_id, $formula);
        try {
            LeaderboardUpdated::dispatch(LeaderboardScopeType::Exam, $publication->public_id, now()->utc()->toIso8601String());
        } catch (Throwable) {
            // HTTP/PostgreSQL fallback remains authoritative when broadcasting is unavailable.
        }

        return $count;
    }

    /** @param Builder<ExamAttempt> $query */
    private function orderCandidates(Builder $query, RankingAttemptPolicy $policy): void
    {
        if ($policy === RankingAttemptPolicy::FirstValid) {
            $query->orderBy('attempt_no')->orderBy('submitted_at')->orderBy('id');
        } elseif ($policy === RankingAttemptPolicy::BestValid) {
            $query->orderByDesc('final_score')->orderBy('duration_ms')->orderBy('submitted_at')->orderBy('id');
        } elseif ($policy === RankingAttemptPolicy::LatestValid) {
            $query->orderByDesc('submitted_at')->orderByDesc('attempt_no')->orderByDesc('id');
        }
    }
}
