<?php

return [
    'enabled' => env('FORECAST_ENABLED', true),
    'python' => env('FORECAST_PYTHON', 'python'),
    'schedule_token' => env('FORECAST_SCHEDULE_TOKEN'),
    'snapshot_store' => env('FORECAST_SNAPSHOT_STORE', 'file'),
    'snapshot_path' => storage_path('app/private/forecasting/latest.json'),
];
