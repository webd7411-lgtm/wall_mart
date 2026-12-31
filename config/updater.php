<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Update Feed URL
    |--------------------------------------------------------------------------
    |
    | Default URL to the JSON manifest (latest.json) for desktop updates.
    | Can be overridden in .env via UPDATE_FEED_URL or saved from the UI
    | into storage/app/updater/feed_url.json.
    |
    */
    'default_feed_url' => env('UPDATE_FEED_URL', 'https://gupshup.prowave.pk/updates/desktop/latest.json'),

    'feed_url_file' => storage_path('app/updater/feed_url.json'),

    /*
    |--------------------------------------------------------------------------
    | Version & Installer Paths
    |--------------------------------------------------------------------------
    */
    'install_info_path' => base_path('../installer/install.json'),

    'fallback_version' => env('APP_VERSION', '1.0.0'),

    'script_path' => base_path('../installer/update.ps1'),

    /*
    |--------------------------------------------------------------------------
    | Runtime State Files
    |--------------------------------------------------------------------------
    */
    'status_file' => storage_path('app/updater/status.json'),

    'lock_file' => storage_path('app/updater/update.lock'),

    /*
    |--------------------------------------------------------------------------
    | Network Timeout (seconds)
    |--------------------------------------------------------------------------
    */
    'timeout' => (int) env('UPDATE_CHECK_TIMEOUT', 10),
];
