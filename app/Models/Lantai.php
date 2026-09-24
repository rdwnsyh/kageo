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

class Lantai extends Model
{
    use Blameable, HasFactory, HasPublicUuid, SoftDeletes, SyncsPostgresSequence;

    protected $fillable = [
        'storage_id',
        'nama',
    ];

    public function storage(): BelongsTo
    {
        return $this->belongsTo(Storage::class);
    }

    public function dataKoleksi(): HasMany
    {
        return $this->hasMany(DataKoleksi::class, 'lantai_id');
    }
}
