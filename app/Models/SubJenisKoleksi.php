<?php

namespace App\Models;

use App\Models\Concerns\Blameable;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\SyncsPostgresSequence;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubJenisKoleksi extends Model
{
    use Blameable, HasFactory, HasPublicUuid, SoftDeletes, SyncsPostgresSequence;

    protected $fillable = [
        'jenis_koleksi_id',
        'kelompok_koleksi_id',
        'nama_subjenis_koleksi',
        'kode',
    ];

    public function jenis_koleksi(): BelongsTo
    {
        return $this->belongsTo(JenisKoleksi::class);
    }

    public function jenisKoleksi(): BelongsTo
    {
        return $this->belongsTo(JenisKoleksi::class, 'jenis_koleksi_id');
    }

    public function kelompok_koleksi(): BelongsTo
    {
        return $this->belongsTo(KelompokKoleksi::class);
    }

    public function kelompokKoleksi(): BelongsTo
    {
        return $this->belongsTo(KelompokKoleksi::class, 'kelompok_koleksi_id');
    }

    public function dataKoleksi(): HasMany
    {
        return $this->hasMany(DataKoleksi::class, 'sub_jenis_koleksi_id');
    }
}
