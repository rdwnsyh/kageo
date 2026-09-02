<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserCollectionScope extends Model
{
    protected $fillable = [
        'user_id',
        'role_name',
        'kelompok_koleksi_id',
        'jenis_koleksi_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kelompokKoleksi(): BelongsTo
    {
        return $this->belongsTo(KelompokKoleksi::class);
    }

    public function jenisKoleksi(): BelongsTo
    {
        return $this->belongsTo(JenisKoleksi::class);
    }
}
