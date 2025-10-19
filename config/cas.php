<?php
// config/cas.php

return [
    /*
    |--------------------------------------------------------------------------
    | CAS Server Configuration - ESDM
    |--------------------------------------------------------------------------
    | Auto-detect environment:
    | - Development/Local: ngembangin.esdm.go.id
    | - Production: auth.esdm.go.id
    */
    'cas_hostname' => env(
        'CAS_HOSTNAME',
        in_array(config('app.env', 'production'), ['local', 'development'])
            ? 'ngembangin.esdm.go.id'
            : 'auth.esdm.go.id'
    ),

    'cas_real_hosts' => env(
        'CAS_REAL_HOSTS',
        in_array(config('app.env', 'production'), ['local', 'development'])
            ? 'ngembangin.esdm.go.id'
            : 'auth.esdm.go.id'
    ),

    'cas_port' => (int) env('CAS_PORT', 443),
    'cas_uri' => env('CAS_URI', '/cas'),

    /*
    |--------------------------------------------------------------------------
    | Protocol Version & SAML Support
    |--------------------------------------------------------------------------
    */
    'cas_version' => env('CAS_VERSION', '3.0'),
    'cas_enable_saml' => (bool) env('CAS_ENABLE_SAML', false),

    /*
    |--------------------------------------------------------------------------
    | Security Configuration
    |--------------------------------------------------------------------------
    */
    'cas_validation' => env(
        'CAS_VALIDATION',
        config('app.env') === 'production' ? 'ca' : ''
    ),
    'cas_cert' => env('CAS_CERT', ''),
    'cas_validate_cn' => (bool) env(
        'CAS_VALIDATE_CN',
        config('app.env') === 'production'
    ),
    'cas_proxy' => (bool) env('CAS_PROXY', false),

    /*
    |--------------------------------------------------------------------------
    | URL Configuration
    |--------------------------------------------------------------------------
    */
    'cas_login_url' => env('CAS_LOGIN_URL', (function () {
        $hostname = in_array(config('app.env', 'production'), ['local', 'development'])
            ? 'ngembangin.esdm.go.id'
            : 'auth.esdm.go.id';
        return "https://{$hostname}/cas/login";
    })()),

    'cas_logout_url' => env('CAS_LOGOUT_URL', (function () {
        $hostname = in_array(config('app.env', 'production'), ['local', 'development'])
            ? 'ngembangin.esdm.go.id'
            : 'auth.esdm.go.id';
        return "https://{$hostname}/cas/logout";
    })()),

    'cas_redirect_path' => env('CAS_REDIRECT_PATH', '/admin'),
    'cas_logout_redirect' => env('CAS_LOGOUT_REDIRECT', env('APP_URL', 'http://127.0.0.1:8000')),

    /*
    |--------------------------------------------------------------------------
    | Session Management
    |--------------------------------------------------------------------------
    */
    'cas_session_name' => env('CAS_SESSION_NAME', 'KaGeoAuth'),
    'cas_control_session' => (bool) env('CAS_CONTROL_SESSIONS', false),

    /*
    |--------------------------------------------------------------------------
    | Development & Debugging
    |--------------------------------------------------------------------------
    */
    'cas_debug' => (bool) env(
        'CAS_DEBUG',
        config('app.env') !== 'production'
    ),
    'cas_verbose_errors' => (bool) env(
        'CAS_VERBOSE_ERRORS',
        config('app.env') !== 'production'
    ),
    'cas_masquerade' => env('CAS_MASQUERADE', ''),
];
