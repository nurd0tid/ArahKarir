<?php

return [
    'max_active_devices' => (int) env('AUTH_MAX_ACTIVE_DEVICES', 1),
    'challenge_ttl_seconds' => (int) env('AUTH_DEVICE_CHALLENGE_TTL_SECONDS', 300),
    'touch_interval_seconds' => (int) env('AUTH_SESSION_TOUCH_INTERVAL_SECONDS', 300),
];
