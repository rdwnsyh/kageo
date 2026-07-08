<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use ReflectionObject;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mendukung deployment di subpath (mis. https://domain/kageo) hanya dengan
 * satu variabel env: APP_BASE_PATH.
 *
 *   APP_BASE_PATH=        -> deploy di root domain (default, middleware no-op)
 *   APP_BASE_PATH=/kageo  -> app diakses di https://domain/kageo
 *
 * Didaftarkan sebagai GLOBAL middleware (bootstrap/app.php) sehingga berjalan
 * SEBELUM routing. Tugasnya:
 *   1. Memberitahu Laravel base directory-nya (SCRIPT_NAME) supaya router
 *      mencocokkan route TANPA prefix — apa pun konfigurasi web server.
 *   2. Memaksa semua url()/asset()/route()/redirect() ikut prefix subpath.
 *
 * Catatan: APP_URL berisi domain SAJA (tanpa subpath) — prefix ditambahkan di sini.
 */
class ForceBasePath
{
    /** Properti internal Symfony Request yang di-cache dan perlu dihitung ulang. */
    private const CACHED_PROPS = ['requestUri', 'baseUrl', 'basePath', 'pathInfo'];

    public function handle(Request $request, Closure $next): Response
    {
        $basePath = rtrim((string) env('APP_BASE_PATH', ''), '/');

        if ($basePath !== '' && ! app()->runningInConsole()) {
            $path = '/' . ltrim(explode('?', (string) $request->server->get('REQUEST_URI', ''), 2)[0], '/');

            // Hanya strip kalau web server memang meneruskan prefix (mis. /kageo/koleksi).
            // Kalau web server sudah menghapusnya, blok ini dilewati dengan aman.
            if ($path === $basePath || str_starts_with($path, $basePath . '/')) {
                $request->server->set('SCRIPT_NAME', $basePath . '/index.php');
                $request->server->set('PHP_SELF', $basePath . '/index.php');
                // Deteksi baseUrl Symfony memakai basename(SCRIPT_FILENAME).
                $request->server->set('SCRIPT_FILENAME', public_path('index.php'));

                // Request sudah sempat meng-cache path/baseUrl saat capture;
                // reset agar dihitung ulang memakai SCRIPT_NAME yang baru.
                $this->resetResolvedRequestCache($request);
            }

            // Semua URL yang di-generate ikut prefix subpath, dengan host & scheme
            // MENGIKUTI request. Jadi aplikasi bisa diakses via domain MAUPUN IP
            // (akses via IP tidak lagi dilempar ke domain). Prefix /kageo tetap ikut.
            // Catatan: URL di CLI/queue tetap pakai APP_URL (ForceBasePath tak jalan di console).
            URL::forceRootUrl($request->getSchemeAndHttpHost() . $basePath);
        }

        return $next($request);
    }

    private function resetResolvedRequestCache(Request $request): void
    {
        $ref = new ReflectionObject($request);

        foreach (self::CACHED_PROPS as $prop) {
            if ($ref->hasProperty($prop)) {
                $property = $ref->getProperty($prop);
                $property->setAccessible(true);
                $property->setValue($request, null);
            }
        }
    }
}
