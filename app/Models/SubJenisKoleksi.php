<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubJenisKoleksi extends Model
{
    use HasFactory;

    protected $fillable = [
        'jenis_koleksi_id',
        'nama_jenis_koleksi',
    ];

    public function jenis_koleksi(): BelongsTo
    {
        return $this->belongsTo(JenisKoleksi::class);
    }
}
