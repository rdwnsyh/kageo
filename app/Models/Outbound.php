<?php

namespace App\Models;

use App\Models\Concerns\Blameable;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Outbound extends Model
{
    use Blameable, HasFactory, HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'user_id',
        'number',
        'notes',
        'tanggal_outbound',
        // 'ktp',
        'surat',
        'tujuan',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OutboundItem::class);
    }
}
