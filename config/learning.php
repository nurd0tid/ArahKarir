<?php

return [
    'live_class_upcoming_horizon_hours' => (int) env('LIVE_CLASS_UPCOMING_HORIZON_HOURS', 168),
    'live_class_internal_join_ttl_seconds' => (int) env('LIVE_CLASS_INTERNAL_JOIN_TTL_SECONDS', 60),
    'stage_progression' => [
        'passing_score' => (float) env('STAGE_PROGRESSION_PASSING_SCORE', 70),
    ],
    'demo_group_urls' => [
        'telegram_free' => env('GROUP_TELEGRAM_FREE_URL', 'https://telegram.org/'),
        'whatsapp_free' => env('GROUP_WHATSAPP_FREE_URL', 'https://www.whatsapp.com/communities/'),
        'whatsapp_premium' => env('GROUP_WHATSAPP_PREMIUM_URL', 'https://www.whatsapp.com/communities/'),
    ],
];
