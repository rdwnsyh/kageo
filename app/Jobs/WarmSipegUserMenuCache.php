<?php

namespace App\Jobs;

use App\Providers\Filament\AdminPanelProvider;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Mengisi cache info SIPEG (Unit/Jabatan) untuk topbar di background,
 * supaya render halaman panel tidak pernah menunggu API SIPEG.
 * Lihat AdminPanelProvider::getCachedSipegData().
 */
class WarmSipegUserMenuCache implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $nip) {}

    public function handle(): void
    {
        AdminPanelProvider::getSipegData($this->nip);
    }
}
