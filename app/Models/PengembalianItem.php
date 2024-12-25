<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengembalianItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'pengembalian_id',
        'loan_item_id',
        'koleksi_id',
        //'nama_koleksi',
        'jumlah',
        'kondisi'
    ];

    public function loanItem()
    {
        return $this->belongsTo(LoanItem::class);
    }

    public function pengembalian()
    {
        return $this->belongsTo(Pengembalian::class);
    }

    public function koleksi(): BelongsTo
    {
        return $this->belongsTo(DataKoleksi::class, 'koleksi_id');
    }
}
