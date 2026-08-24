<?php

use App\Actions\Operations\RecordSchedulerHeartbeat;

function readinessDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

it('reports PostgreSQL Redis and fresh scheduler readiness with the API envelope', function () {
    config()->set('operations.health.require_scheduler_heartbeat', true);
    app(RecordSchedulerHeartbeat::class)->execute();

    $response = $this->withHeader('X-Request-ID', '01K3M9T7QK0000000000000888')
        ->getJson(route('health.ready'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('code', 'SYSTEM_READY')
        ->assertJsonPath('data.status', 'ready')
        ->assertJsonPath('data.checks.database', true)
        ->assertJsonPath('data.checks.redis_default', true)
        ->assertJsonPath('data.checks.redis_cache', true)
        ->assertJsonPath('data.checks.redis_session', true)
        ->assertJsonPath('data.checks.redis_queue', true);

    expect($response->json('meta.request_id'))->toBe('01K3M9T7QK0000000000000888');
})->skip(fn (): bool => ! readinessDatabaseTestsEnabled(), 'Requires configured PostgreSQL and Redis infrastructure.');

it('returns safe 503 when a required dependency is unavailable', function () {
    $original = config('database.default');
    config()->set('database.default', 'missing-readiness-connection');

    try {
        $this->getJson(route('health.ready'))
            ->assertServiceUnavailable()
            ->assertJsonPath('code', 'SYSTEM_NOT_READY')
            ->assertJsonPath('data.status', 'not_ready')
            ->assertJsonPath('data.checks.database', false)
            ->assertJsonMissingPath('data.exception');
    } finally {
        config()->set('database.default', $original);
    }
})->skip(fn (): bool => ! readinessDatabaseTestsEnabled(), 'Requires configured PostgreSQL and Redis infrastructure.');
