<?php

namespace App\Services\Keycloak;

use RuntimeException;

/**
 * Dilempar sebagai ganti `header('Location: ...'); exit;` bawaan Jumbojett.
 *
 * Dengan exit, siklus response Laravel dipotong: session (state/nonce/PKCE
 * verifier yang baru saja ditulis) TIDAK ikut tersimpan, sehingga callback
 * berikutnya selalu gagal "Unable to determine state". Controller menangkap
 * exception ini dan mengembalikan RedirectResponse normal.
 */
class OidcRedirectRequired extends RuntimeException
{
    public function __construct(public readonly string $url)
    {
        parent::__construct('OIDC redirect required: '.$url);
    }
}
