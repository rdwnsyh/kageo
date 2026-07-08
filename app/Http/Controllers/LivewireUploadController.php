<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\URL;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\FileUploadController;

/**
 * Override controller upload Livewire agar signature divalidasi RELATIF
 * (hanya path, tanpa host/scheme). Ini membuat upload tahan terhadap:
 *   - akses multi-host (domain & IP),
 *   - reverse proxy / F5 yang mengubah host/scheme (X-Forwarded-*),
 *   - beda http/https antara saat URL ditandatangani vs divalidasi.
 *
 * Berpasangan dengan swap GenerateSignedUploadUrl di AppServiceProvider yang
 * menandatangani URL secara relatif (absolute: false).
 */
class LivewireUploadController extends FileUploadController
{
    public function handle()
    {
        abort_unless(URL::hasValidSignature(request(), absolute: false), 401);

        $disk = FileUploadConfiguration::disk();

        $filePaths = $this->validateAndStore(request('files'), $disk);

        return ['paths' => $filePaths];
    }
}
