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

    public function lantai(): HasMany
    {
        return $this->hasMany(Lantai::class);
    }
}
