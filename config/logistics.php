<?php

return [
    'statuses' => [
        'created',
        'assigned',
        'picked_up',
        'in_transit',
        'delivered',
        'failed',
    ],
    'webhooks' => [
        'max_attempts' => (int) env('LOGISTICS_WEBHOOK_MAX_ATTEMPTS', 6),
        'base_backoff_seconds' => (int) env('LOGISTICS_WEBHOOK_BASE_BACKOFF_SECONDS', 30),
    ],
    'tracking' => [
        'snapshot_interval_seconds' => (int) env('LOGISTICS_TRACKING_SNAPSHOT_INTERVAL_SECONDS', 60),
    ],
];
