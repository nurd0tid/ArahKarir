<?php

return [
    'transactional_queue' => env('NOTIFICATION_TRANSACTIONAL_QUEUE', 'critical-mail'),
    'live_class_reminders_enabled' => (bool) env('LIVE_CLASS_REMINDERS_ENABLED', false),
    'live_class_reminder_minutes' => array_values(array_filter(array_map('intval', explode(',', (string) env('LIVE_CLASS_REMINDER_MINUTES', '1440,60'))), fn (int $minutes): bool => $minutes > 0)),
];
