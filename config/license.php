<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Annual License
    |--------------------------------------------------------------------------
    | Two modes:
    |   env  - dates come from this .env (best for the hosted/online installation)
    |   file - dates come from a signed storage/app/license/license.lic file
    |          (best for the offline desktop installation)
    */

    'enabled' => (bool) env('LICENSE_ENABLED', false),

    'mode' => env('LICENSE_MODE', 'env'),

    'file_path' => env('LICENSE_FILE_PATH', storage_path('app/license/license.lic')),

    // Used only by `php artisan license:generate` on the operator's PC.
    // NEVER ship this private key with the client software.
    'private_key_path' => env('LICENSE_PRIVATE_KEY_PATH', storage_path('app/license-keys/private.pem')),

    // Timestamps without an explicit timezone are interpreted in this timezone.
    'timezone' => env('LICENSE_TIMEZONE', 'Asia/Karachi'),

    /*
    |--------------------------------------------------------------------------
    | Env mode values
    |--------------------------------------------------------------------------
    */
    'starts_at' => env('LICENSE_STARTS_AT'),
    'expires_at' => env('LICENSE_EXPIRES_AT'),
    'warning_days' => (int) env('LICENSE_WARNING_DAYS', 10),
    'grace_days' => (int) env('LICENSE_GRACE_DAYS', 0),

    /*
    |--------------------------------------------------------------------------
    | Defaults used in both modes
    |--------------------------------------------------------------------------
    | A signed license.lic may carry its own values for these.
    */
    'warning_message' => env('LICENSE_WARNING_MESSAGE', '{days} days left'),
    'grace_message' => env('LICENSE_GRACE_MESSAGE', 'License expired — grace period ends {date}'),
    'lock_message' => env('LICENSE_LOCK_MESSAGE', 'License expired. Please contact support to renew.'),
    'not_started_message' => env('LICENSE_NOT_STARTED_MESSAGE', 'License is not active yet.'),
    'contact' => env('LICENSE_CONTACT', ''),

    // Legacy setting kept for older config files. The machine ID is now stored
    // permanently after first generation so it never changes on a licensed PC.
    'machine_cache_minutes' => (int) env('LICENSE_MACHINE_CACHE_MINUTES', 360),

    // Routes that stay open while locked (login, lock/upload page, sync).
    'bypass_routes' => [
        'software',
        'software.login',
        'license.locked',
        'license.status',
        'license.upload',
        'admin.sync_to_cloud',
        'api.receive_sync',
    ],
];
