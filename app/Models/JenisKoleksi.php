<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JenisKoleksi extends Model
{
    protected $fillable = [
        'nama_jenis_koleksi',
        'kelompok_koleksi_id',
    ];

    public function dataKoleksi(): HasMany
    {
        return $this->hasMany(DataKoleksi::class, 'jenis_koleksi_id');
    }

    public function kelompok_koleksi(): BelongsTo
    {
        return $this->belongsTo(KelompokKoleksi::class);
    }
}
