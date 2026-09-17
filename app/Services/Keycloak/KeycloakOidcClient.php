<?php

namespace App\Services\Keycloak;

use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Jumbojett\OpenIDConnectClient;

/**
 * Client OIDC untuk I AM ESDM (Keycloak).
 *
 * Dua penyesuaian terhadap Jumbojett bawaan:
 *
 *  1. State / nonce / PKCE code_verifier disimpan di SESSION LARAVEL, bukan
 *     $_SESSION native. Laravel tidak pernah memanggil session_start(), jadi
 *     versi bawaan akan membuat cookie PHPSESSID kedua yang lepas dari
 *     lifetime/driver (redis) sesi aplikasi.
 *  2. redirect() melempar OidcRedirectRequired alih-alih exit, supaya response
 *     tetap melewati middleware Laravel (session tersimpan, prefix subpath
 *     terjaga).
 */
class KeycloakOidcClient extends OpenIDConnectClient
{
    protected ?string $lastRequestUrl = null;

    protected mixed $lastResponseBody = null;

    public static function make(): self
    {
        $client = new self(
            config('keycloak.issuer'),
            config('keycloak.client_id'),
            config('keycloak.client_secret'),
        );

        $client->setRedirectURL(static::redirectUri());
        $client->setTimeout((int) config('keycloak.timeout', 15));

        $verify = (bool) config('keycloak.verify_ssl', true);
        $client->setVerifyPeer($verify);
        $client->setVerifyHost($verify);

        if ($scopes = (array) config('keycloak.scopes', [])) {
            $client->addScope($scopes);
        }

        if ($method = config('keycloak.code_challenge_method')) {
            $client->setCodeChallengeMethod($method);
        }

        return $client;
    }

    /**
     * URL callback. Default-nya dihitung dari route agar otomatis ikut host
     * request + prefix subpath (APP_BASE_PATH), bukan hardcode APP_URL.
     */
    public static function redirectUri(): string
    {
        return config('keycloak.redirect_uri') ?: route('sso.callback');
    }

    public static function postLogoutRedirectUri(): string
    {
        // Default ke /login (ikut host + APP_BASE_PATH) karena HANYA URL itu
        // yang terdaftar sebagai Valid Post Logout Redirect URI di Keycloak
        // (lihat docs/sso-keycloak.md). URL lain, termasuk /admin/login,
        // ditolak Keycloak dengan "Invalid redirect uri" (HTTP 400) sehingga
        // user tertahan di halaman error Keycloak setelah logout.
        return config('keycloak.post_logout_redirect_uri') ?: route('login');
    }

    /**
     * Apakah kredensial SSO sudah terisi? Dipakai untuk fallback ke form login
     * biasa selama kredensial dari Admin IAM belum turun.
     */
    public static function isConfigured(): bool
    {
        return filled(config('keycloak.issuer'))
            && filled(config('keycloak.client_id'))
            && filled(config('keycloak.client_secret'));
    }

    public function endSessionUrl(?string $idTokenHint = null): string
    {
        $params = ['client_id' => config('keycloak.client_id')];

        if ($idTokenHint) {
            $params['id_token_hint'] = $idTokenHint;
        }

        $params['post_logout_redirect_uri'] = static::postLogoutRedirectUri();

        return rtrim((string) config('keycloak.issuer'), '/')
            .'/protocol/openid-connect/logout?'
            .http_build_query($params);
    }

    public function redirect(string $url)
    {
        throw new OidcRedirectRequired($url);
    }

    /**
     * Respons mentah terakhir dari server — dipakai untuk pesan error yang
     * bisa didiagnosa. Tanpa ini, WAF ESDM yang membalas HTML 403 (IP belum
     * di-whitelist) hanya muncul sebagai "property_exists(): ... null given"
     * dari dalam library.
     */
    public function lastResponseSummary(): array
    {
        return [
            'url' => $this->lastRequestUrl,
            // Properti, bukan getResponseCode(): getter bawaan bertipe int dan
            // melempar TypeError kalau autentikasi gagal sebelum ada request
            // HTTP sama sekali — log error malah berubah jadi HTTP 500.
            'http_code' => $this->responseCode,
            'content_type' => $this->getResponseContentType(),
            'body' => Str::limit((string) $this->lastResponseBody, 500),
        ];
    }

    protected function fetchURL(string $url, ?string $post_body = null, array $headers = [])
    {
        $this->lastRequestUrl = $url;
        $this->lastResponseBody = parent::fetchURL($url, $post_body, $headers);

        return $this->lastResponseBody;
    }

    protected function startSession()
    {
        // Session Laravel sudah dimulai oleh middleware StartSession.
    }

    protected function commitSession()
    {
        // Ditulis otomatis di akhir request oleh middleware StartSession.
    }

    protected function getSessionKey(string $key)
    {
        // Jumbojett memakai `false` sebagai penanda "tidak ada".
        return Session::get($key, false);
    }

    protected function setSessionKey(string $key, $value)
    {
        Session::put($key, $value);
    }

    protected function unsetSessionKey(string $key)
    {
        Session::forget($key);
    }
}
