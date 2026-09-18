<?php

/*
|--------------------------------------------------------------------------
| Integrasi I AM ESDM (Keycloak / OIDC)
|--------------------------------------------------------------------------
|
| Menggantikan integrasi SSO lama yang memakai protokol CAS. Kredensial
| (ISSUER / CLIENT_ID / CLIENT_SECRET) diterbitkan Tim Administrator IAM ESDM
| lewat tiket JIRA. Lihat docs/sso-keycloak.md.
|
*/

return [
    'issuer' => env('KEYCLOAK_ISSUER'),
    'client_id' => env('KEYCLOAK_CLIENT_ID'),
    'client_secret' => env('KEYCLOAK_CLIENT_SECRET'),

    /*
    | Dibiarkan kosong => dihitung dari route('sso.callback') saat request,
    | sehingga otomatis mengikuti host + prefix subpath (APP_BASE_PATH).
    | Isi manual HANYA kalau URL yang didaftarkan ke Admin IAM berbeda.
    */
    'redirect_uri' => env('KEYCLOAK_REDIRECT_URI'),
    'post_logout_redirect_uri' => env('KEYCLOAK_POST_LOGOUT_REDIRECT_URI'),

    /*
    | Scope tambahan di luar 'openid' (selalu ikut dikirim oleh library).
    */
    'scopes' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('KEYCLOAK_SCOPES', 'profile,email'))
    ))),

    /*
    | Jeda minimum antar refresh-token check oleh CheckKeycloakSession
    | (detik). 5400 = 1,5 jam.
    */
    'session_check_interval' => (int) env('KEYCLOAK_SESSION_CHECK_INTERVAL', 5400),

    /*
    | Prefix key pemetaan "SID Keycloak -> session id Laravel" di cache.
    | Dipakai back-channel logout untuk membunuh sesi lokal browser terkait.
    */
    'session_map_prefix' => env('KEYCLOAK_SESSION_MAP_PREFIX', 'keycloak_session_sid_'),

    /*
    | Halaman tujuan setelah login SSO berhasil.
    */
    'redirect_after_login' => env('KEYCLOAK_REDIRECT_AFTER_LOGIN', '/admin'),

    /*
    | Verifikasi TLS ke server Keycloak. JANGAN dimatikan di production:
    | request ini membawa client_secret dan menukar authorization code.
    */
    'verify_ssl' => filter_var(env('KEYCLOAK_VERIFY_SSL', true), FILTER_VALIDATE_BOOLEAN),
    'timeout' => (int) env('KEYCLOAK_HTTP_TIMEOUT', 15),

    /*
    | PKCE. Keycloak (RHBK) mendukung S256. Kosongkan untuk menonaktifkan.
    */
    'code_challenge_method' => env('KEYCLOAK_CODE_CHALLENGE_METHOD', 'S256'),

    /*
    | Cara Keycloak mengembalikan code ke callback. 'fragment' menaruh
    | code/state/iss di "#..." yang tak pernah dikirim browser ke server;
    | halaman jembatan (auth.sso-callback) meneruskannya TANPA `iss`.
    | Perlu karena WAF ESDM menahan berapa menit request /kageo/* yang
    | query-nya berisi "https://" — dan Keycloak selalu mengirim
    | iss=https://... (lihat docs/sso-keycloak.md). Isi 'query' untuk
    | kembali ke perilaku standar.
    */
    'response_mode' => env('KEYCLOAK_RESPONSE_MODE', 'fragment'),
];
