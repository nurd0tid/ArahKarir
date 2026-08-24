<?php

return [
    'health' => [
        'token' => env('HEALTH_CHECK_TOKEN'),
        'allowed_ips' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('HEALTH_CHECK_ALLOWED_IPS', '127.0.0.1,::1')),
        ))),
        'redis_connections' => ['default', 'cache', 'session', 'queue'],
        'require_scheduler_heartbeat' => (bool) env('HEALTH_REQUIRE_SCHEDULER_HEARTBEAT', false),
        'scheduler_heartbeat_store' => env('HEALTH_SCHEDULER_HEARTBEAT_STORE', 'redis'),
        'scheduler_heartbeat_key' => 'operations:scheduler:heartbeat',
        'scheduler_max_age_seconds' => (int) env('HEALTH_SCHEDULER_MAX_AGE_SECONDS', 180),
    ],

    'pgbouncer' => [
        'enabled' => (bool) env('PGBOUNCER_ENABLED', false),
        'evaluation_connection_utilization_percent' => 70,
        'evaluation_free_connection_floor_percent' => 20,
        'pool_mode' => env('PGBOUNCER_POOL_MODE', 'transaction'),
    ],
];
