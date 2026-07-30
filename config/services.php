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

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SITE_SECRET'),
    ],

    'sipeg' => [
        'base_url' => env('SIPEG_API_HOST', env('SIPEG_HOST', 'https://apicdev.esdm.go.id/development/dev-sandbox')),
        'client_id' => env('SIPEG_API_ID', env('SIPEG_ID', '')),
        'client_secret' => env('SIPEG_API_SECRET', env('SIPEG_SECRET', '')),
        'api_key' => env('SIPEG_APIKEY', 'SIPEG'),
    ],

    'wilayah' => [
        'base_url' => env('WILAYAH_API_URL', 'https://apicdev.esdm.go.id/development/dev-sandbox'),
        'client_id' => env('WILAYAH_CLIENT_ID', ''),
        'client_secret' => env('WILAYAH_CLIENT_SECRET', ''),
        'verify_ssl' => env('WILAYAH_VERIFY_SSL', false),
    ],

    /*
    | API Noreply Mail ESDM — dipakai untuk mengirim email reset password
    | (lihat App\Services\EsdmMailService). Auth: basic auth.
    */
    'esdm_mail' => [
        'base_url' => env('ESDM_MAIL_BASE_URL', 'https://apicdev.esdm.go.id/development/dev-sandbox'),
        'username' => env('ESDM_MAIL_USERNAME', ''),
        'password' => env('ESDM_MAIL_PASSWORD', ''),
        'timeout' => (int) env('ESDM_MAIL_TIMEOUT', 15),
        // Verifikasi sertifikat TLS AKTIF (sertifikat apicdev.esdm.go.id valid,
        // sudah diuji). Jangan dimatikan kecuali benar-benar terpaksa: request ini
        // membawa basic auth + tautan reset password.
        'verify_ssl' => env('ESDM_MAIL_VERIFY_SSL', true),
    ],
];
