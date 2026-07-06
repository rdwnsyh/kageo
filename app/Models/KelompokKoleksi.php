<?php

namespace App\Models;

use App\Models\Concerns\Blameable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KelompokKoleksi extends Model
{
    use Blameable;

    protected $fillable = [
        'name',
        'kategori_bmn',
        'gambar',
    ];

    // Add accessor untuk kolom gambar
    public function getGambarAttribute($value)
    {
        if (is_resource($value)) {
            return stream_get_contents($value);
        }
        return $value;
    }

    public function dataKoleksi(): HasMany
    {
        return $this->hasMany(DataKoleksi::class, 'kelompok_koleksi_id');
    }
}