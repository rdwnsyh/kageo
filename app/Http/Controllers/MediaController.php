<?php

namespace App\Http\Controllers;

use App\Support\Uploads;
use Aws\S3\Exception\S3Exception;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Proxy file unggahan dari disk uploads (S3 ESDM) ke browser.
 *
 * S3 ESDM (StorageGRID) hanya bisa diakses dari server yang di-whitelist,
 * jadi browser tidak bisa diberi URL bucket/presigned. Route "/media/{path}"
 * men-stream object lewat app, meneruskan header Range (seek video/audio)
 * dan If-None-Match (cache browser).
 *
 * Route ini sengaja di luar grup "web" (tanpa session/cookie): dipanggil
 * untuk setiap <img>, jangan sampai tiap gambar menulis session.
 */
class MediaController extends Controller
{
    /** Folder dokumen pribadi: hanya untuk user login (route media.private). */
    public const PRIVATE_DIRECTORIES = ['ktp', 'surat'];

    /** Tipe yang aman ditampilkan inline; selain ini dipaksa download. */
    private const INLINE_PREFIXES = ['image/', 'audio/', 'video/', 'application/pdf'];

    public function private(Request $request, string $folder, string $path): Response
    {
        return $this($request, "{$folder}/{$path}");
    }

    public function __invoke(Request $request, string $path): Response
    {
        $path = Uploads::normalize($path);

        abort_if($path === null || in_array('..', explode('/', $path), true), 404);

        // Path di DB dipakai apa adanya (gambar koleksi memang disimpan di
        // folder "storage/..."). Data lama yang menyimpan awalan URL
        // "storage/" dicoba juga tanpa awalan itu.
        $candidates = array_unique(array_filter([
            $path,
            str_starts_with($path, 'storage/') ? substr($path, strlen('storage/')) : null,
        ]));

        // Jaga-jaga kalau path dokumen pribadi (mis. "storage/ktp/...") lolos
        // dari pola route publik.
        $isPrivate = collect($candidates)->contains(
            fn (string $candidate) => in_array(strtok($candidate, '/'), self::PRIVATE_DIRECTORIES, true)
        );
        abort_if($isPrivate && ! $request->user(), 404);

        foreach ($candidates as $candidate) {
            if ($response = $this->fromUploads($request, $candidate, $isPrivate) ?? $this->fromLocal($candidate, $isPrivate)) {
                return $response;
            }
        }

        abort(404);
    }

    private function fromUploads(Request $request, string $path, bool $isPrivate): ?Response
    {
        $disk = Uploads::disk();

        if (! $disk instanceof AwsS3V3Adapter) {
            return null;
        }

        $params = [
            'Bucket' => $disk->getConfig()['bucket'],
            'Key' => $disk->path($path),
        ];

        $range = $request->header('Range');
        if (is_string($range) && preg_match('/^bytes=\d*-\d*$/', $range)) {
            $params['Range'] = $range;
        }

        if ($etag = $request->header('If-None-Match')) {
            $params['IfNoneMatch'] = $etag;
        }

        try {
            $object = $disk->getClient()->getObject($params);
        } catch (S3Exception $e) {
            return match ($e->getStatusCode()) {
                416 => response('', 416),
                // Belum ada di S3: coba file lama di storage/app/public.
                403, 404 => null,
                default => throw $e,
            };
        }

        // SDK AWS tidak menganggap 304 sebagai error: body-nya kosong.
        if (($object['@metadata']['statusCode'] ?? 200) === 304) {
            return response('', 304, array_filter(['ETag' => $request->header('If-None-Match')]));
        }

        $contentType = (string) ($object['ContentType'] ?: 'application/octet-stream');
        $body = $object['Body'];

        $response = new StreamedResponse(function () use ($body) {
            while (! $body->eof()) {
                echo $body->read(1024 * 256);
                flush();
            }
        }, isset($params['Range']) && $object['ContentRange'] ? 206 : 200);

        $response->headers->add(array_filter([
            'Content-Type' => $contentType,
            'Content-Length' => $object['ContentLength'],
            'Content-Range' => $object['ContentRange'] ?? null,
            'Accept-Ranges' => 'bytes',
            'ETag' => $object['ETag'] ?? null,
            'Last-Modified' => $object['LastModified']?->format(DATE_RFC7231),
        ], fn ($value) => $value !== null && $value !== ''));

        return $this->withSafetyHeaders($response, $contentType, $isPrivate);
    }

    /** File lama yang belum dipindah (uploads:sync) / disk uploads lokal. */
    private function fromLocal(string $path, bool $isPrivate): ?Response
    {
        $disk = Storage::disk(Uploads::LEGACY_DISK);

        if (! $disk->exists($path)) {
            return null;
        }

        // BinaryFileResponse sudah menangani Range/ETag sendiri.
        return $this->withSafetyHeaders(response()->file($disk->path($path)), (string) $disk->mimeType($path), $isPrivate);
    }

    /**
     * File unggahan disajikan dari origin yang sama dengan app: cegah
     * SVG/HTML berbahaya dieksekusi saat dibuka langsung.
     */
    private function withSafetyHeaders(Response $response, string $contentType, bool $isPrivate): Response
    {
        // Nama file unggahan selalu acak/unik, jadi aman di-cache browser —
        // tapi dokumen pribadi jangan disimpan di cache bersama (proxy/CDN).
        if ($isPrivate) {
            $response->setPrivate();
            $response->headers->addCacheControlDirective('no-store');
        } else {
            $response->setPublic();
            $response->setMaxAge(86400);
        }

        $inline = ! str_contains($contentType, 'svg')
            && collect(self::INLINE_PREFIXES)->contains(fn ($prefix) => str_starts_with($contentType, $prefix));

        if (! $inline) {
            $response->headers->set('Content-Disposition', 'attachment');
            $response->headers->set('Content-Security-Policy', "default-src 'none'; sandbox");
        }

        return $response;
    }
}
