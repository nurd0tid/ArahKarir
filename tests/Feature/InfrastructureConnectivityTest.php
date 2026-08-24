<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

test('the application connects to PostgreSQL and Redis', function () {
    expect(DB::connection()->getDriverName())->toBe('pgsql')
        ->and((int) DB::selectOne('select 1 as connected')->connected)->toBe(1);

    $redisResponse = Redis::connection()->command('ping');

    expect($redisResponse)->toBeIn([true, 'PONG']);
})->skip(
    fn (): bool => ! filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL),
    'Set RUN_INFRASTRUCTURE_TESTS=true when PostgreSQL and Redis are available.',
);
