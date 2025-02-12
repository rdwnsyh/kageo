<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KelompokKoleksi extends Model
{
    protected $fillable = [
        'name',
        'kategori_bmn',
        'gambar',
    ];

    public function dataKoleksi(): HasMany
    {
        return $this->hasMany(DataKoleksi::class, 'kelompok_koleksi_id');
    }
}
