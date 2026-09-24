<?php

namespace App\Models;

use App\Models\Concerns\Blameable;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\SyncsPostgresSequence;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JenisKoleksi extends Model
{
    use Blameable, HasPublicUuid, SoftDeletes, SyncsPostgresSequence;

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

    public function kelompokKoleksi(): BelongsTo
    {
        return $this->belongsTo(KelompokKoleksi::class, 'kelompok_koleksi_id');
    }

    protected static function booted()
    {
        static::deleting(function ($jenisKoleksi) {
            // Prevent permanent force delete if the record is in use
            if ($jenisKoleksi->isForceDeleting()) {
                if ($jenisKoleksi->dataKoleksi()->exists() || $jenisKoleksi->sub_jenis_koleksis()->exists()) {
                    return false;
                }
            }
        });
    }
}
