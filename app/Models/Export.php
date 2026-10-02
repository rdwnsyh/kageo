<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Filament\Actions\Exports\Models\Export as FilamentExport;
use Illuminate\Database\Eloquent\Builder;

/**
 * Model export Filament dengan UUID sebagai route key, agar URL unduhan
 * (/filament/exports/{uuid}/...) tidak membuka ID auto-increment.
 * Didaftarkan di AppServiceProvider lewat container binding.
 */
class Export extends FilamentExport
{
    use HasPublicUuid;

    /**
     * Tentukan kriteria ekspor yang dapat dipangkas (pruned).
     * Berkas ekspor yang lebih lama dari 7 hari akan dihapus otomatis dari disk & database.
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<=', now()->subDays(7));
    }

    /**
     * Bersihkan folder dan berkas ekspor di disk saat model dipangkas.
     */
    public function pruning(): void
    {
        $this->deleteFileDirectory();
    }
}
