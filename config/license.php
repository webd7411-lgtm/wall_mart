<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Annual License (date lock)
    |--------------------------------------------------------------------------
    | Set these values in .env. All dates use the timezone below.
    | Leave starts_at / expires_at empty to turn that limit off.
    */

    'enabled' => (bool) env('LICENSE_ENABLED', false),

    // License start date/time. Before this, software shows the lock page.
    // Format: "YYYY-MM-DD HH:MM" (HH:MM optional, 00:00 used if empty).
    'starts_at' => env('LICENSE_STARTS_AT'),

    // License end date/time. After this, software shows the lock page.
    'expires_at' => env('LICENSE_EXPIRES_AT'),

    'timezone' => env('LICENSE_TIMEZONE', 'Asia/Karachi'),

    // Small top banner starts this many days before expiry.
    'warning_days' => (int) env('LICENSE_WARNING_DAYS', 10),

    // Short banner text. Placeholders: {days} and {date}
    'warning_message' => env('LICENSE_WARNING_MESSAGE', '{days} days left'),

    // Text on the lock page.
    'lock_message' => env('LICENSE_LOCK_MESSAGE', 'License expired. Please contact support to renew.'),

    'not_started_message' => env('LICENSE_NOT_STARTED_MESSAGE', 'License is not active yet.'),

    // Optional contact line shown on the lock page.
    'contact' => env('LICENSE_CONTACT', ''),

    // Routes that stay open while locked (sync, login, lock page).
    'bypass_routes' => [
        'software',
        'software.login',
        'license.locked',
        'admin.sync_to_cloud',
        'api.receive_sync',
    ],
];
