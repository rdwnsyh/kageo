<?php

namespace App\Models;

use App\Models\Concerns\Blameable;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\SyncsPostgresSequence;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KelompokKoleksi extends Model
{
    use Blameable, HasPublicUuid, SoftDeletes, SyncsPostgresSequence;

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

    public function jenisKoleksi(): HasMany
    {
        return $this->hasMany(JenisKoleksi::class, 'kelompok_koleksi_id');
    }

    public function subJenisKoleksi(): HasMany
    {
        return $this->hasMany(SubJenisKoleksi::class, 'kelompok_koleksi_id');
    }
}
