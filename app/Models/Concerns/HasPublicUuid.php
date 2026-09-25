<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

/**
 * Menyembunyikan ID auto-increment dari URL: model mendapat kolom `uuid`
 * yang terisi otomatis saat dibuat dan dipakai sebagai route key, sehingga
 * route model binding, Filament getUrl() dan route() menghasilkan UUID.
 * Primary key `id` tetap integer untuk relasi/foreign key.
 *
 * UUID yang tidak valid di URL langsung 404 (lihat HasUniqueStringIds).
 */
trait HasPublicUuid
{
    use HasUuids;

    /**
     * Hanya kolom `uuid` yang diisi UUID; primary key tetap auto-increment.
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Filter berdasarkan satu atau beberapa UUID dari input pengguna (URL/query
     * string). Nilai yang bukan UUID dibuang dulu, karena di PostgreSQL membanding
     * kolom uuid dengan string sembarang memicu error SQL, bukan hasil kosong.
     */
    public function scopeWhereUuid(Builder $query, mixed $uuids): Builder
    {
        $valid = array_values(array_filter(
            (array) $uuids,
            fn ($uuid) => is_string($uuid) && Str::isUuid($uuid),
        ));

        return $query->whereIn($query->qualifyColumn('uuid'), $valid);
    }

    /**
     * ID internal untuk UUID dari input pengguna (mis. nilai filter di URL),
     * atau null kalau UUID tidak valid / tidak ditemukan.
     */
    public static function idForUuid(mixed $uuid): ?int
    {
        return static::query()->whereUuid($uuid)->value('id');
    }
}
