<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris riwayat perpindahan status workflow sebuah data koleksi.
 */
class WorkflowHistory extends Model
{
    protected $table = 'workflow_histories';

    protected $fillable = [
        'data_koleksi_id',
        'from_status',
        'to_status',
        'user_id',
        'catatan',
    ];

    public function data_koleksi(): BelongsTo
    {
        return $this->belongsTo(DataKoleksi::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Judul event yang enak dibaca, mis. "Diteruskan ke Verifikator".
     */
    public function getTitleAttribute(): string
    {
        if ($this->from_status === null) {
            return 'Data dibuat';
        }

        return match ($this->to_status) {
            DataKoleksi::WORKFLOW_DRAFT                  => 'Dikembalikan ke Draft',
            DataKoleksi::WORKFLOW_KURATOR                => 'Diteruskan ke Kurator',
            DataKoleksi::WORKFLOW_VERIFIKATOR            => 'Diteruskan ke Verifikator',
            DataKoleksi::WORKFLOW_REGISTRAR              => 'Diteruskan ke Registrar',
            DataKoleksi::WORKFLOW_SELESAI                => 'Disetujui — nomor registrasi & inventaris terbit',
            DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR     => 'Dikembalikan ke Kurator',
            DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR => 'Dikembalikan ke Verifikator',
            default                                      => 'Status diubah menjadi ' . (DataKoleksi::workflowStatusLabels()[$this->to_status] ?? $this->to_status),
        };
    }

    public function getIconAttribute(): string
    {
        return match ($this->to_status) {
            DataKoleksi::WORKFLOW_DRAFT                  => 'heroicon-o-pencil-square',
            DataKoleksi::WORKFLOW_KURATOR                => 'heroicon-o-magnifying-glass',
            DataKoleksi::WORKFLOW_VERIFIKATOR            => 'heroicon-o-shield-check',
            DataKoleksi::WORKFLOW_REGISTRAR              => 'heroicon-o-clipboard-document-check',
            DataKoleksi::WORKFLOW_SELESAI                => 'heroicon-o-check-badge',
            DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
            DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR => 'heroicon-o-arrow-uturn-left',
            default                                      => 'heroicon-o-arrow-right',
        };
    }

    public function getColorAttribute(): string
    {
        return DataKoleksi::workflowStatusColor($this->to_status ?? 'draft');
    }

    /**
     * Nama pelaku beserta perannya, mis. "Budi (Kurator)".
     * Null jika pelakunya tidak tercatat — bagian "oleh ..." disembunyikan di tampilan.
     */
    public function getActorAttribute(): ?string
    {
        if (! $this->user) {
            return null;
        }

        $role = collect($this->user->getRoleNames())->first();

        return $role ? "{$this->user->name} ({$role})" : $this->user->name;
    }
}
