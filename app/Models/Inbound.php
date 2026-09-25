<?php

namespace App\Models;

use App\Models\Concerns\Blameable;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// use Illuminate\Database\Eloquent\SoftDeletes;

class Inbound extends Model
{
    use Blameable, HasFactory, HasPublicUuid;

    protected $fillable = [
        'user_id',
        'number',
        'notes',
        'tanggal_inbound',
        'surat',
        'asal_koleksi',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InboundItem::class);
    }

    public function koleksi(): BelongsTo
    {
        return $this->belongsTo(DataKoleksi::class);
    }

    public function storage(): BelongsTo
    {
        return $this->belongsTo(Storage::class);
    }
}
