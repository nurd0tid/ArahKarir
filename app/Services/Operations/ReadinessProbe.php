<?php

namespace App\Services\Operations;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

final class ReadinessProbe
{
    /** @return array{ready: bool, checks: array<string, bool>, checked_at: string} */
    public function run(): array
    {
        $checks = ['application' => true];

        try {
            DB::select('SELECT 1');
            $checks['database'] = true;
        } catch (Throwable) {
            $checks['database'] = false;
        }

        foreach ((array) config('operations.health.redis_connections', ['default']) as $connection) {
            $name = is_string($connection) ? $connection : 'invalid';
            try {
                Redis::connection($name)->command('ping');
                $checks['redis_'.$name] = true;
            } catch (Throwable) {
                $checks['redis_'.$name] = false;
            }
        }

        if ((bool) config('operations.health.require_scheduler_heartbeat', false)) {
            $heartbeat = null;
            try {
                $heartbeat = Cache::store((string) config('operations.health.scheduler_heartbeat_store', 'redis'))
                    ->get((string) config('operations.health.scheduler_heartbeat_key', 'operations:scheduler:heartbeat'));
            } catch (Throwable) {
                // A failed backing store is represented by the false check below.
            }

            $checks['scheduler'] = is_numeric($heartbeat)
                && now()->timestamp - (int) $heartbeat <= (int) config('operations.health.scheduler_max_age_seconds', 180);
        }

        return [
            'ready' => ! in_array(false, $checks, true),
            'checks' => $checks,
            'checked_at' => now()->utc()->toIso8601String(),
        ];
    }
}
