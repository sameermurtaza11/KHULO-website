<?php

return [
    // Staff must pass a TOTP check to enter /admin. Only switch off for local development.
    'require_2fa' => env('ADMIN_2FA_REQUIRED', true),

    'clamav' => [
        'enabled' => env('CLAMAV_ENABLED', false),
        'binary' => env('CLAMAV_BINARY', 'clamdscan'),
    ],

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret' => env('TURNSTILE_SECRET'),
    ],

    // Roles that may see each admin area (owner always has access to everything)
    'roles' => [
        'orders' => ['owner', 'ops', 'sales'],
        'quotes' => ['owner', 'ops', 'sales'],
        'customers' => ['owner', 'ops', 'sales'],
        'catalog' => ['owner', 'ops'],
        'prices' => ['owner'],
        'suppliers' => ['owner', 'ops'],
        'finance' => ['owner'],
        'content' => ['owner', 'sales'],
        'users' => ['owner'],
        'settings' => ['owner'],
    ],

    'locales' => ['en' => 'English', 'ur' => 'Roman Urdu'],
];
