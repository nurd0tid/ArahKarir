<?php

namespace App\Actions\Ranking;

use App\Enums\LeaderboardScopeType;
use App\Events\LeaderboardUpdated;
use App\Models\LeaderboardEntry;
use App\Models\RankingSeason;
use App\Models\RankingSeasonExam;
use App\Services\Ranking\LeaderboardHotStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final readonly class RebuildSeasonLeaderboard
{
    public function __construct(private LeaderboardHotStore $hotStore) {}

    public function execute(RankingSeason $season): int
    {
        $included = $season->exams()->get()->keyBy('exam_publication_id');
        $generation = (string) Str::ulid();
        $count = DB::transaction(function () use ($season, $included, $generation): int {
            $currentUserId = null;
            $rows = [];
            $count = 0;

            foreach (LeaderboardEntry::query()
                ->where('scope_type', LeaderboardScopeType::Exam)
                ->whereIn('exam_publication_id', $included->keys())
                ->orderBy('user_id')
                ->orderBy('exam_publication_id')
                ->lazy(500) as $entry) {
                if ($currentUserId !== null && $currentUserId !== $entry->user_id && $rows !== []) {
                    $this->persist($season, $generation, $rows);
                    $rows = [];
                    $count++;
                }
                $currentUserId = $entry->user_id;
                $configuration = $included->get($entry->exam_publication_id);
                if ($configuration instanceof RankingSeasonExam) {
                    $rows[] = [$entry, $configuration];
                }
            }
            if ($rows !== []) {
                $this->persist($season, $generation, $rows);
                $count++;
            }

            LeaderboardEntry::query()->where('scope_type', LeaderboardScopeType::Season)->where('scope_id', $season->getKey())->where('generation_id', '!=', $generation)->delete();

            return $count;
        });

        $this->hotStore->rebuild(LeaderboardScopeType::Season, (int) $season->getKey(), $season->public_id, $season->formula_version);
        try {
            LeaderboardUpdated::dispatch(LeaderboardScopeType::Season, $season->public_id, now()->utc()->toIso8601String());
        } catch (Throwable) {
            // HTTP/PostgreSQL fallback remains authoritative when broadcasting is unavailable.
        }

        return $count;
    }

    /** @param non-empty-list<array{LeaderboardEntry, RankingSeasonExam}> $rows */
    private function persist(RankingSeason $season, string $generation, array $rows): void
    {
        [$first] = $rows[0];
        $points = 0.0;
        $normalizedTotal = 0.0;
        $duration = 0;
        $reachedAt = $first->reached_at;
        foreach ($rows as [$entry, $configuration]) {
            $minimum = (float) $configuration->configured_min_score;
            $maximum = (float) $configuration->configured_max_score;
            $normalized = min(1, max(0, ((float) $entry->display_score - $minimum) / max(0.001, $maximum - $minimum)));
            $points += $normalized * 1000 * (float) $configuration->weight;
            $normalizedTotal += (float) $entry->normalized_score;
            $duration += (int) $entry->duration_ms;
            if ($entry->reached_at > $reachedAt) {
                $reachedAt = $entry->reached_at;
            }
        }
        $completed = count($rows);
        LeaderboardEntry::query()->updateOrCreate(
            ['scope_type' => LeaderboardScopeType::Season, 'scope_id' => $season->getKey(), 'user_id' => $first->user_id],
            ['exam_publication_id' => null, 'ranking_season_id' => $season->getKey(), 'counted_attempt_id' => null, 'user_public_id_snapshot' => $first->user_public_id_snapshot, 'display_name_snapshot' => $first->display_name_snapshot, 'display_score' => round($points, 3), 'normalized_score' => round($normalizedTotal / $completed, 3), 'duration_ms' => $duration, 'completed_exams' => $completed, 'average_normalized_score' => round($normalizedTotal / $completed, 3), 'rank_sort_key' => round($points, 3), 'reached_at' => $reachedAt, 'formula_version' => $season->formula_version, 'generation_id' => $generation],
        );
    }
}
