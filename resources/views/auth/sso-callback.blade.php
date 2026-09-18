<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Memproses login SSO…</title>
    <style>
        body { font-family: system-ui, sans-serif; display: grid; place-items: center; min-height: 100vh; margin: 0; color: #374151; }
        a { color: #2563eb; }
    </style>
</head>
<body>
    <p>Memproses login SSO…</p>
    <noscript>
        <p>Login SSO memerlukan JavaScript. <a href="{{ $retryUrl }}">Coba lagi</a></p>
    </noscript>
    <script>
        (function () {
            // Keycloak (response_mode=fragment) menaruh hasil login di "#...".
            // Pindahkan ke query string TANPA parameter berisi URL (iss,
            // error_uri): WAF ESDM menahan request /kageo/* yang query-nya
            // memuat "https://". Issuer tetap diverifikasi dari ID token.
            var params = new URLSearchParams(window.location.hash.slice(1));

            if (!params.has('code') && !params.has('error')) {
                window.location.replace(@json($retryUrl));
                return;
            }

            params.delete('iss');
            params.delete('error_uri');
            window.location.replace(window.location.pathname + '?' + params.toString());
        })();
    </script>
</body>
</html>
