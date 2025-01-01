<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisKoleksi extends Model
{
    protected $fillable = [
        'nama',
        'kategori_bmn',
        'gambar',
    ];

    public function dataKoleksi(): HasMany
    {
        return $this->hasMany(DataKoleksi::class, 'jenis_koleksi_id');
    }
}
