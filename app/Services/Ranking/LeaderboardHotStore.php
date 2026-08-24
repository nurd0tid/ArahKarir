<?php

namespace App\Services\Ranking;

use App\Enums\LeaderboardScopeType;
use App\Models\LeaderboardEntry;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Throwable;

final readonly class LeaderboardHotStore
{
    public function rebuild(LeaderboardScopeType $scope, int $scopeId, string $scopePublicId, string $formulaVersion): bool
    {
        $key = $this->key($scope, $scopePublicId, $formulaVersion);

        try {
            $redis = Redis::connection((string) config('ranking.redis_connection', 'ranking'));
            $redis->del($key);
            LeaderboardEntry::query()
                ->where('scope_type', $scope)
                ->where('scope_id', $scopeId)
                ->orderByDesc('rank_sort_key')
                ->limit((int) config('ranking.redis_top_limit', 200))
                ->get(['user_public_id_snapshot', 'rank_sort_key'])
                ->each(fn (LeaderboardEntry $entry) => $redis->zadd($key, (float) $entry->rank_sort_key, $entry->user_public_id_snapshot));
            $redis->expire($key, (int) config('ranking.redis_ttl_seconds', 86400));

            return true;
        } catch (Throwable $exception) {
            Log::warning('leaderboard.redis_rebuild_failed', ['scope' => $scope->value, 'scope_public_id' => $scopePublicId, 'exception' => $exception::class]);

            return false;
        }
    }

    public function key(LeaderboardScopeType $scope, string $scopePublicId, string $formulaVersion): string
    {
        return 'app:v1:leaderboard:'.$scope->value.':'.$scopePublicId.':v'.$formulaVersion;
    }
}
