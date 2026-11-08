<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Version (Semantic Versioning)
    |--------------------------------------------------------------------------
    |
    | Sumber kebenaran: file VERSION di root proyek (MAJOR.MINOR.PATCH).
    | Bisa di-override lewat APP_VERSION (mis. dari pipeline CI).
    |
    */

    'version' => env('APP_VERSION') ?: (is_file(base_path('VERSION')) ? trim(file_get_contents(base_path('VERSION'))) : 'dev'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Base Path (subpath deployment)
    |--------------------------------------------------------------------------
    |
    | Prefix subpath saat app dideploy bukan di root domain (mis. "/kageo").
    | Kosong = deploy di root. DIBACA lewat config() (bukan env() langsung)
    | supaya tetap benar setelah `php artisan config:cache` — env() di luar
    | file config akan null saat config di-cache.
    |
    */

    'base_path' => rtrim((string) env('APP_BASE_PATH', ''), '/'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'UTC'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
    |----------------------------------------------------------------------
    | SIPEG API Configuration
    |----------------------------------------------------------------------
    |
    | Configuration settings for SIPEG API integration
    |
    */

    'sipeg' => [
        'api_key' => env('SIPEG_API_KEY', 'SIPEG'),
        'client_id' => env('SIPEG_API_ID', '5897834908d5db144568df1dae481874'),
        'client_secret' => env('SIPEG_API_SECRET', '5abb3ccc210f3e4082b9f15723612673'),
        'base_url' => env('SIPEG_API_HOST', 'https://apicdev.esdm.go.id/development/dev-sandbox'),
        'timeout' => env('SIPEG_API_TIMEOUT', 30),
        'verify_ssl' => env('SIPEG_VERIFY_SSL', true),
    ],
];
