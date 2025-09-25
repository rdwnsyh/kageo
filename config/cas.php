<?php
// config/cas.php

return [
    /*
    |--------------------------------------------------------------------------
    | CAS Server Configuration - ESDM
    |--------------------------------------------------------------------------
    | Core settings for CAS authentication with ESDM's server
    */
    'cas_hostname' => env('CAS_HOSTNAME', 'auth.esdm.go.id'),
    'cas_real_hosts' => env('CAS_REAL_HOSTS', 'auth.esdm.go.id'), // For load balancing
    'cas_port' => env('CAS_PORT', 443),
    'cas_uri' => env('CAS_URI', '/cas'),

    /*
    |--------------------------------------------------------------------------
    | Protocol Version & SAML Support
    |--------------------------------------------------------------------------
    | CAS protocol version and SAML configuration for extended attributes
    */
    'cas_version' => env('CAS_VERSION', '3.0'), // Using latest stable version
    'cas_enable_saml' => env('CAS_ENABLE_SAML', true), // Enable for attribute support

    /*
    |--------------------------------------------------------------------------
    | Security Configuration
    |--------------------------------------------------------------------------
    | Critical security settings - always validate in production
    */
    'cas_validation' => env('CAS_VALIDATION', 'ca'), // Use CA validation in production
    'cas_cert' => env('CAS_CERT', storage_path('certs/cas.pem')),
    'cas_validate_cn' => env('CAS_VALIDATE_CN', true),
    'cas_proxy' => env('CAS_PROXY', false),

    /*
    |--------------------------------------------------------------------------
    | URL Configuration
    |--------------------------------------------------------------------------
    | Authentication endpoints and redirects
    */
    'cas_login_url' => env('CAS_LOGIN_URL', 'https://auth.esdm.go.id/cas/login'),
    'cas_logout_url' => env('CAS_LOGOUT_URL', 'https://auth.esdm.go.id/cas/logout'),
    'cas_redirect_path' => env('CAS_REDIRECT_PATH', '/dashboard'),
    'cas_logout_redirect' => env('CAS_LOGOUT_REDIRECT', env('APP_URL')),
    'cas_client_service' => env('CAS_CLIENT_SERVICE', env('APP_URL') . '/cas/callback'),

    /*
    |--------------------------------------------------------------------------
    | Session Management
    |--------------------------------------------------------------------------
    | Laravel will handle sessions unless explicitly configured otherwise
    */
    'cas_session_name' => env('CAS_SESSION_NAME', 'KaGeoAuth'),
    'cas_control_session' => env('CAS_CONTROL_SESSIONS', false),

    /*
    |--------------------------------------------------------------------------
    | Development & Debugging
    |--------------------------------------------------------------------------
    | These should be disabled in production
    */
    'cas_debug' => env('CAS_DEBUG', env('APP_DEBUG', false)),
    'cas_verbose_errors' => env('CAS_VERBOSE_ERRORS', env('APP_DEBUG', false)),
    'cas_masquerade' => env('CAS_MASQUERADE', null),
];
