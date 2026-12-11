<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'db_user' => [
        'enabled' => (bool) env('DB_USER_ENABLED', true),
        'auth' => (bool) env('DB_USER_AUTH', true),
        // Role awal untuk akun db_user yang belum punya profil akses lokal.
        'default_role' => env('DB_USER_DEFAULT_ROLE', 'STAFF'),
        // Username db_user yang otomatis mendapat role admin saat provisioning.
        'admin_usernames' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('DB_USER_ADMIN_USERNAMES', 'admin'))
        ))),
        'auto_provision' => (bool) env('DB_USER_AUTO_PROVISION', true),
    ],

];
