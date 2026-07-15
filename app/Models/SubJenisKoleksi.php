<?php

namespace App\Models;

use App\Models\Concerns\Blameable;
use App\Models\Concerns\SyncsPostgresSequence;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubJenisKoleksi extends Model
{
    use HasFactory, Blameable, SyncsPostgresSequence;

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

    public function kelompok_koleksi(): BelongsTo
    {
        return $this->belongsTo(KelompokKoleksi::class);
    }
}
