<?php

return [
    'exam_formula_version' => 'exam_v1',
    'redis_top_limit' => 200,
    'redis_ttl_seconds' => 86400,
    'redis_connection' => env('REDIS_RANKING_CONNECTION', 'ranking'),
    'page_size' => 20,
];
