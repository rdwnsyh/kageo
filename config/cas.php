<?php
// config/cas.php

return [
    // Server CAS ESDM
    'cas_hostname' => env('CAS_HOSTNAME', 'auth.esdm.go.id'),
    'cas_port' => env('CAS_PORT', 443),
    'cas_uri' => env('CAS_URI', '/cas'),
    'cas_version' => env('CAS_VERSION', "3.0"),
    'cas_debug' => env('CAS_DEBUG', false),
    'cas_verbose_errors' => env('CAS_VERBOSE_ERRORS', true),

    // Service URL - URL aplikasi Anda
    'cas_client_service' => env('CAS_CLIENT_SERVICE', 'https://nadinestaging.esdm.go.id/api/login_sso'),

    // URL logout
    'cas_logout_url' => env('CAS_LOGOUT_URL', ''),
    'cas_logout_redirect' => env('CAS_LOGOUT_REDIRECT', 'https://nadinestaging.esdm.go.id'),

    // SSL Configuration
    'cas_cert' => env('CAS_CERT', ''),
    'cas_validate_cn' => env('CAS_VALIDATE_CN', true),

    // Routes
    'cas_login_route' => 'sso.login',
    'cas_logout_route' => 'sso.logout',

    // Session
    'cas_session_name' => 'CASUser',
    'cas_control_sessions' => false,

    // Real hosts untuk development
    'cas_real_hosts' => env('CAS_REAL_HOSTS', 'auth.esdm.go.id'),

    // Masquerading untuk testing (hanya untuk development)
    'cas_masquerading' => env('CAS_MASQUERADING', ''),

    // Proxy settings
    'cas_proxy' => false,
    'cas_proxy_url' => '',
    'cas_pgt_storage' => '',
    'cas_proxied_services' => [],

    // Validation method
    'cas_validation' => 'self',
];
