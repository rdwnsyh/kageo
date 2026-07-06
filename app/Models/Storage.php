<?php

namespace App\Models;

use App\Models\Concerns\Blameable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Storage extends Model
{
    use Blameable;

    protected $fillable = [
        'nama',
    ];

    // No. Storage displays/stores as two digits when it is a plain number (e.g. 3 => "03").
    public function setNamaAttribute($value): void
    {
        $this->attributes['nama'] = DataKoleksi::padStorageNumber($value);
    }

    public function lantai(): HasMany
    {
        return $this->hasMany(Lantai::class);
    }
}
