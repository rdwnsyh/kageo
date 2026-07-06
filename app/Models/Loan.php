<?php

namespace App\Models;

use App\Models\Concerns\Blameable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Loan extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, Blameable;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected $fillable = [
        'user_id',
        'number',
        'deskripsi',
        'loan_date',
        'start_date',
        'end_date',
        'ktp',
        'surat',
        'status',
        'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LoanItem::class);
    }

    public function koleksi(): BelongsTo
    {
        return $this->belongsTo(DataKoleksi::class, 'koleksi_id');
    }

    protected static function booted()
    {
        static::created(function ($loan) {
            $loan->refresh();

            foreach ($loan->items as $item) {
                $dataKoleksi = $item->koleksi;

                if ($dataKoleksi) {
                    //Log::info("Updating collection ID {$dataKoleksi->id} to 'Dipinjam'");
                    $dataKoleksi->update(['status_koleksi' => 'Dipinjam']);
                } else {
                    //Log::error("Collection not found for item ID {$item->id}");
                }
            }
        });
    }
}
