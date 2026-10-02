<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Uploads;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadsMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_disk_follows_config(): void
    {
        config(['filesystems.uploads' => 's3']);

        $this->assertSame('s3', Uploads::diskName());
    }

    public function test_url_keeps_stored_path_and_uses_fallback(): void
    {
        config(['filesystems.uploads' => 'public']);

        // Gambar koleksi memang disimpan di folder "storage/" — jangan dibuang.
        $this->assertSame(Storage::disk('public')->url('storage/a.jpg'), Uploads::url('storage/a.jpg'));
        $this->assertSame(Storage::disk('public')->url('default.jpg'), Uploads::url(null, Uploads::DEFAULT_IMAGE));
        $this->assertNull(Uploads::url(''));
    }

    public function test_media_route_serves_collection_image_in_storage_folder_and_legacy_prefix(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('storage/baru.jpg', 'gambar baru');
        Storage::disk('public')->put('koleksi/lama.jpg', 'gambar lama');
        config(['filesystems.uploads' => 'public']);

        $this->get('/media/storage/baru.jpg')->assertOk();
        // Data lama yang menyimpan awalan URL "storage/".
        $this->get('/media/storage/koleksi/lama.jpg')->assertOk();
    }

    public function test_media_route_serves_local_upload(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('koleksi/a.jpg', 'gambar');
        config(['filesystems.uploads' => 'public']);

        $this->get('/media/koleksi/a.jpg')
            ->assertOk()
            ->assertHeaderMissing('Content-Disposition')
            ->assertCookieMissing(config('session.cookie'));
    }

    public function test_media_route_forces_download_for_unsafe_types(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('koleksi/x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        config(['filesystems.uploads' => 'public']);

        $this->get('/media/koleksi/x.svg')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment');
    }

    public function test_media_route_rejects_missing_and_traversal(): void
    {
        Storage::fake('public');
        config(['filesystems.uploads' => 'public']);

        $this->get('/media/tidak/ada.jpg')->assertNotFound();
        $this->get('/media/koleksi/../../.env')->assertNotFound();
    }

    public function test_ktp_and_surat_require_login(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('ktp/a.jpg', 'ktp');
        Storage::disk('public')->put('surat/b.pdf', 'surat');
        config(['filesystems.uploads' => 'public']);

        $this->get('/media/ktp/a.jpg')->assertRedirect();
        $this->get('/media/surat/b.pdf')->assertRedirect();
        $this->get('/media/storage/ktp/a.jpg')->assertNotFound();

        $this->actingAs(User::factory()->create());

        $this->get('/media/ktp/a.jpg')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/media/surat/b.pdf')->assertOk();
    }
}
