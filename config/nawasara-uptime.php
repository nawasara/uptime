<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Scheduler
    |--------------------------------------------------------------------------
    */
    'scheduler' => [
        'enabled' => env('UPTIME_SCHEDULER_ENABLED', true),
    ],

    // Minutes between sync runs (default: every 1 minute — DB read is cheap).
    'sync_interval' => env('UPTIME_SYNC_INTERVAL', 1),

    /*
    |--------------------------------------------------------------------------
    | Kuma DB config
    |--------------------------------------------------------------------------
    | The Kuma database lives on the same MySQL server monitored by
    | nawasara/database-monitor. We reuse MysqlConnection (same Vault creds)
    | and query cross-database via `terraform_uptime_kuma.<table>` prefix.
    */
    'kuma_database' => env('UPTIME_KUMA_DATABASE', 'terraform_uptime_kuma'),
    'kuma_version'  => env('UPTIME_KUMA_VERSION', '2.0.0-beta.3'),

    // Link to the Kuma admin UI (for "Buka di Kuma" buttons).
    'kuma_url' => env('UPTIME_KUMA_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | Heartbeat sparkline window
    |--------------------------------------------------------------------------
    */
    'sparkline_hours' => env('UPTIME_SPARKLINE_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Uptime windows (days) used in stat_daily aggregation
    |--------------------------------------------------------------------------
    */
    'uptime_windows' => [1, 7, 30],
];
