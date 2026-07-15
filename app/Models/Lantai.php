<?php

namespace App\Models;

use App\Models\Concerns\Blameable;
use App\Models\Concerns\SyncsPostgresSequence;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lantai extends Model
{
    use HasFactory, Blameable, SyncsPostgresSequence;

    protected $fillable = [
        'storage_id',
        'nama',
    ];

    public function storage(): BelongsTo
    {
        return $this->belongsTo(Storage::class);
    }
}
