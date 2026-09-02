<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Wilayah extends Model
{
    protected $table = 'wilayahs';

    protected $fillable = [
        'kode',
        'nama',
        'level',
        'parent_kode',
    ];

    /**
     * Scope for provinsi
     */
    public function scopeProvinsi(Builder $query): Builder
    {
        return $query->where('level', 'provinsi');
    }

    /**
     * Scope for kota/kabupaten
     */
    public function scopeKota(Builder $query): Builder
    {
        return $query->where('level', 'kota');
    }

    /**
     * Scope for kecamatan
     */
    public function scopeKecamatan(Builder $query): Builder
    {
        return $query->where('level', 'kecamatan');
    }

    /**
     * Scope for desa/kelurahan
     */
    public function scopeDesa(Builder $query): Builder
    {
        return $query->where('level', 'desa');
    }

    /**
     * Scope for matching parent_kode (exact match or prefix match like "11" for "11.01")
     */
    public function scopeByParent(Builder $query, string $parentKode): Builder
    {
        return $query->where(function (Builder $q) use ($parentKode) {
            $q->where('parent_kode', $parentKode)
                ->orWhere('kode', 'like', $parentKode . '.%')
                ->orWhere('kode', 'like', $parentKode . '%');
        });
    }
}
