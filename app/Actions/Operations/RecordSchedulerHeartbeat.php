<?php

namespace App\Actions\Operations;

use Illuminate\Support\Facades\Cache;

final class RecordSchedulerHeartbeat
{
    public function execute(): void
    {
        Cache::store((string) config('operations.health.scheduler_heartbeat_store', 'redis'))->put(
            (string) config('operations.health.scheduler_heartbeat_key', 'operations:scheduler:heartbeat'),
            now()->timestamp,
            now()->addMinutes(10),
        );
    }
}
