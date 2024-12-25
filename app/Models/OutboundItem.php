<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutboundItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'outbound_id',
        'koleksi_id',
        'nama_koleksi',
        'jumlah'
    ];

    public function koleksi(): BelongsTo
    {
        return $this->belongsTo(DataKoleksi::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
