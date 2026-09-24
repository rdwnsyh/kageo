<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_id',
        'koleksi_id',
        'nama_koleksi',
        'jumlah',
        'gambar',
        'status',
    ];

    /**
     * Item yang ditolak sejak awal tidak pernah dipinjamkan, jadi tidak ikut dikembalikan.
     */
    public function scopeReturnable(Builder $query): Builder
    {
        return $query->where('status', '!=', 'Ditolak');
    }

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    public function koleksi(): BelongsTo
    {
        return $this->belongsTo(DataKoleksi::class, 'koleksi_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
