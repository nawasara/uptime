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
    'kuma_version' => env('UPTIME_KUMA_VERSION', '2.0.0-beta.3'),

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

    /*
    |--------------------------------------------------------------------------
    | Peringatan situs mati
    |--------------------------------------------------------------------------
    |
    | Paket ini memang ada untuk memberi tahu bahwa sebuah situs mati, tetapi
    | sampai 4 September 2026 ia hanya menyalin keadaan dari Kuma ke basis data
    | dan berhenti di sana. Statusnya benar di dasbor; tak ada yang membacanya.
    |
    | Enam jam, bukan sehari: situs mati menuntut tindakan sekarang, dan
    | pengingat berkala masih berguna selama belum pulih. Tetapi bukan tiap jam
    | — satu situs yang mati semalaman akan menenggelamkan yang lain.
    |
    */
    'alerts' => [
        'enabled' => env('UPTIME_ALERTS_ENABLED', true),
        'cooldown_minutes' => (int) env('UPTIME_ALERT_COOLDOWN', 360),
    ],

];
