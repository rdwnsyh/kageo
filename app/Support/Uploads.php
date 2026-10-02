<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Titik tunggal untuk disk file unggahan (lihat config filesystems.uploads).
 *
 * Disk-nya bisa "public" (lokal) atau "s3" (Object Storage ESDM), dipilih
 * lewat env UPLOAD_DISK. Semua FileUpload/ImageColumn/view memakai helper
 * ini supaya pindah storage cukup ganti env, tanpa ubah kode.
 */
class Uploads
{
    public const DEFAULT_IMAGE = 'default.jpg';

    /** Disk lokal tempat file sebelum pindah ke S3 (fallback baca). */
    public const LEGACY_DISK = 'public';

    public static function diskName(): string
    {
        return (string) config('filesystems.uploads', 'public');
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(static::diskName());
    }

    /**
     * URL publik (root-relative, sadar subpath) untuk path yang tersimpan di DB.
     * Path dipakai apa adanya — gambar koleksi memang disimpan di folder
     * "storage/" (FileUpload ->directory('storage')).
     */
    public static function url(?string $path, ?string $fallback = null): ?string
    {
        $path = static::normalize($path) ?? $fallback;

        return $path === null ? null : static::disk()->url($path);
    }

    public static function normalize(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        return ltrim(trim($path), '/');
    }
}
