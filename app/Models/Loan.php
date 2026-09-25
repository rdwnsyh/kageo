<?php

namespace App\Models;

use App\Models\Concerns\Blameable;
use App\Models\Concerns\HasPublicUuid;
use App\Notifications\LoanStatusNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Loan extends Model
{
    use Blameable, HasFactory, HasPublicUuid, LogsActivity, SoftDeletes;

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
        'lokasi_peminjaman',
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

    public function pengembalian(): HasOne
    {
        return $this->hasOne(Pengembalian::class)->latestOfMany();
    }

    public function koleksi(): BelongsTo
    {
        return $this->belongsTo(DataKoleksi::class, 'koleksi_id');
    }

    /**
     * Status final: setelah Disetujui/Ditolak (atau Dikembalikan) status tidak boleh diubah manual.
     * Satu-satunya transisi yang diizinkan adalah Disetujui → Dikembalikan lewat proses pengembalian.
     */
    public const LOCKED_STATUSES = ['Disetujui', 'Ditolak', 'Dikembalikan'];

    public function isStatusLocked(): bool
    {
        return in_array($this->getOriginal('status') ?? $this->status, self::LOCKED_STATUSES, true);
    }

    /**
     * Kirim email status peminjaman ke peminjam (di-queue, setelah commit).
     */
    public function notifyBorrower(): void
    {
        $borrower = $this->user()->first();

        if (blank($borrower?->email)) {
            return;
        }

        $borrower->notify(new LoanStatusNotification($this));
    }

    public static function generateLoanNumber($userId): string
    {
        if (! $userId) {
            return '';
        }

        $lastLoan = static::withTrashed()
            ->where('user_id', $userId)
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = 1;
        if ($lastLoan && $lastLoan->number) {
            $parts = explode('-', $lastLoan->number);
            $lastSequence = (int) end($parts);
            if ($lastSequence > 0) {
                $nextNumber = $lastSequence + 1;
            }
        }

        do {
            $candidate = 'LO-'.$userId.'-'.str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
            $exists = static::withTrashed()->where('number', $candidate)->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $candidate;
    }

    protected static function booted()
    {
        static::creating(function ($loan) {
            if (empty($loan->number) && ! empty($loan->user_id)) {
                $loan->number = static::generateLoanNumber($loan->user_id);
            }
        });

        static::updating(function (Loan $loan) {
            if (! $loan->isDirty('status') || ! $loan->isStatusLocked()) {
                return;
            }

            $from = $loan->getOriginal('status');
            if ($from === 'Disetujui' && $loan->status === 'Dikembalikan') {
                return;
            }

            throw new \LogicException("Status peminjaman {$loan->number} sudah {$from} dan tidak dapat diubah.");
        });

        static::updated(function (Loan $loan) {
            if ($loan->wasChanged('status')) {
                $loan->notifyBorrower();
            }
        });

        static::created(function ($loan) {
            $loan->notifyBorrower();

            $loan->refresh();

            foreach ($loan->items as $item) {
                $dataKoleksi = $item->koleksi;

                if ($dataKoleksi) {
                    // Log::info("Updating collection ID {$dataKoleksi->id} to 'Dipinjam'");
                    $dataKoleksi->update(['status_koleksi' => 'Dipinjam']);
                } else {
                    // Log::error("Collection not found for item ID {$item->id}");
                }
            }
        });
    }
}
