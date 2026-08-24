<?php

namespace App\Services\Ranking;

use App\Enums\LeaderboardScopeType;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final readonly class LeaderboardQueryService
{
    /** @return array<string, mixed> */
    public function page(LeaderboardScopeType $scope, int $scopeId, User $viewer, ?string $search, int $page, int $perPage): array
    {
        $ranked = $this->ranked($scope, $scopeId);
        $query = DB::query()->fromSub($ranked, 'ranked_entries');
        if (filled($search)) {
            $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim((string) $search)));
            $query->whereRaw("LOWER(display_name_snapshot) LIKE ? ESCAPE '\\\\'", ['%'.$term.'%']);
        }

        $paginator = $query->orderBy('position')->paginate(perPage: min(50, max(5, $perPage)), page: max(1, $page));
        $items = collect($paginator->items())->map(fn (object $row): array => $this->present((array) $row))->all();
        $own = DB::query()->fromSub($this->ranked($scope, $scopeId), 'ranked_entries')->where('user_id', $viewer->getKey())->first();
        $updatedAt = DB::table('leaderboard_entries')->where('scope_type', $scope->value)->where('scope_id', $scopeId)->max('updated_at');

        return [
            'items' => $items,
            'own' => is_object($own) ? $this->present((array) $own) : null,
            'pagination' => ['current_page' => $paginator->currentPage(), 'last_page' => $paginator->lastPage(), 'per_page' => $paginator->perPage(), 'total' => $paginator->total()],
            'last_updated_at' => is_string($updatedAt) ? $updatedAt : null,
            'source' => 'postgresql',
            'realtime' => config('broadcasting.default') === 'reverb' ? 'reverb_with_http_fallback' : 'http_polling',
        ];
    }

    private function ranked(LeaderboardScopeType $scope, int $scopeId): Builder
    {
        $order = $scope === LeaderboardScopeType::Exam
            ? 'display_score DESC, duration_ms ASC, reached_at ASC, user_public_id_snapshot ASC'
            : 'display_score DESC, completed_exams DESC, average_normalized_score DESC, duration_ms ASC, reached_at ASC, user_public_id_snapshot ASC';

        return DB::table('leaderboard_entries')
            ->where('scope_type', $scope->value)
            ->where('scope_id', $scopeId)
            ->select(['user_id', 'user_public_id_snapshot', 'display_name_snapshot', 'display_score', 'normalized_score', 'duration_ms', 'completed_exams', 'average_normalized_score', 'reached_at'])
            ->selectRaw("ROW_NUMBER() OVER (ORDER BY {$order}) AS position");
    }

    /** @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function present(array $row): array
    {
        return [
            'rank' => (int) ($row['position'] ?? 0),
            'member_id' => (string) ($row['user_public_id_snapshot'] ?? ''),
            'display_name' => (string) ($row['display_name_snapshot'] ?? ''),
            'score' => (float) ($row['display_score'] ?? 0),
            'normalized_score' => (float) ($row['normalized_score'] ?? 0),
            'duration_ms' => (int) ($row['duration_ms'] ?? 0),
            'completed_exams' => (int) ($row['completed_exams'] ?? 0),
            'average_normalized_score' => (float) ($row['average_normalized_score'] ?? 0),
            'reached_at' => $row['reached_at'] ?? null,
        ];
    }
}
