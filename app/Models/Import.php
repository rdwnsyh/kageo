<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Filament\Actions\Imports\Models\Import as FilamentImport;
use Illuminate\Database\Eloquent\Builder;

/**
 * Model import Filament dengan UUID sebagai route key, agar URL unduhan
 * (/filament/imports/{uuid}/...) tidak membuka ID auto-increment.
 * Didaftarkan di AppServiceProvider lewat container binding.
 */
class Import extends FilamentImport
{
    use HasPublicUuid;

    /**
     * Tentukan kriteria impor yang dapat dipangkas (pruned).
     * Riwayat impor yang lebih lama dari 7 hari akan dihapus otomatis dari database.
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<=', now()->subDays(7));
    }

    /**
     * Bersihkan berkas impor di disk saat model dipangkas.
     */
    public function pruning(): void
    {
        if ($this->file_path && file_exists($this->file_path)) {
            @unlink($this->file_path);
        }
    }
}
