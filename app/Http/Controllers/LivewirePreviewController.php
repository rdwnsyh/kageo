<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Livewire\Drawer\Utils;
use Livewire\Features\SupportFileUploads\FilePreviewController;

/**
 * Override controller preview file Livewire (TemporaryUploadedFile::temporaryUrl())
 * agar signature valid di deployment subpath (mis. /kageo).
 *
 * temporaryUrl() menandatangani URL ABSOLUT memakai forced root dari ForceBasePath
 * ("https://host/kageo/livewire/preview-file/..."), sedangkan controller bawaan
 * memvalidasi request()->url() yang prefix-nya SUDAH di-strip
 * ("https://host/livewire/preview-file/...") -> signature tak cocok -> 401,
 * gambar preview rusak.
 *
 * Solusi: validasi terhadap URL yang direkonstruksi dari root yang sama
 * (url('/') = host request + base path) + path request. Deploy root: identik
 * dengan perilaku bawaan Laravel.
 */
class LivewirePreviewController extends FilePreviewController
{
    public function handle($filename)
    {
        $request = request();

        $signedUrl = rtrim(url('/'), '/') . $request->getPathInfo();
        $queryString = (string) $request->server->get('QUERY_STRING');

        $original = Request::create($signedUrl . ($queryString !== '' ? '?' . $queryString : ''));

        abort_unless(URL::hasValidSignature($original), 401);

        return Utils::pretendPreviewResponseIsPreviewFile($filename);
    }
}
