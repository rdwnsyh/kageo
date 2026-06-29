<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JenisKoleksi extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nama_jenis_koleksi',
        'kelompok_koleksi_id',
    ];

    public function dataKoleksi(): HasMany
    {
        return $this->hasMany(DataKoleksi::class, 'jenis_koleksi_id');
    }

    public function sub_jenis_koleksis(): HasMany
    {
        return $this->hasMany(SubJenisKoleksi::class, 'jenis_koleksi_id');
    }

    public function kelompok_koleksi(): BelongsTo
    {
        return $this->belongsTo(KelompokKoleksi::class);
    }

    protected static function booted()
    {
        static::deleting(function ($jenisKoleksi) {
            // Check if it is used in DataKoleksi
            if ($jenisKoleksi->dataKoleksi()->exists()) {
                throw new \Exception('Data Jenis Koleksi tidak dapat dihapus karena sedang digunakan pada Data Koleksi.');
            }

            // Check if it is used in SubJenisKoleksi
            if ($jenisKoleksi->sub_jenis_koleksis()->exists()) {
                throw new \Exception('Data Jenis Koleksi tidak dapat dihapus karena memiliki data Sub-Jenis Koleksi.');
            }
        });
    }
}
