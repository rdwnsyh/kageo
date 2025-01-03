<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pengembalian extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'number',
        'loan_id',
        'user_id',
        'end_date',
        'loan_date',
        'return_date',
        'surat',
        'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PengembalianItem::class);
    }

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    protected static function booted()
    {
        static::created(function ($return) {
            // Update status Loan menjadi Dikembalikan jika semua item dikembalikan
            $loan = $return->loan;

            if ($loan) {
                $allReturned = true;

                if ($allReturned) {
                    $loan->update(['status' => 'Dikembalikan']);
                }
            }
        });
    }
}
