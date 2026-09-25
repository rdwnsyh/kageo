<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Filament\Actions\Exports\Models\Export as FilamentExport;

/**
 * Model export Filament dengan UUID sebagai route key, agar URL unduhan
 * (/filament/exports/{uuid}/...) tidak membuka ID auto-increment.
 * Didaftarkan di AppServiceProvider lewat container binding.
 */
class Export extends FilamentExport
{
    use HasPublicUuid;
}
