<?php

namespace Tests\Feature;

use App\Filament\Resources\DataKoleksiResource\Pages\EditDataKoleksi;
use App\Livewire\KoleksiDetailPage;
use App\Livewire\KoleksiPage;
use App\Livewire\SearchPage;
use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\User;
use Database\Seeders\ShieldSeeder;
use Database\Seeders\TestingUserSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function koleksi(string $nama = 'Fosil Test', ?KelompokKoleksi $kelompok = null): DataKoleksi
    {
        $kelompok ??= KelompokKoleksi::create([
            'name' => 'Batuan',
            'kategori_bmn' => '13.02.05',
            'created_by' => 1,
            'updated_by' => 1,
        ]);

        return DataKoleksi::create([
            'no_awal' => 'TEST001',
            'nama_koleksi' => $nama,
            'kode_koleksi' => 'BTN',
            'kelompok_koleksi_id' => $kelompok->id,
            'workflow_status' => DataKoleksi::WORKFLOW_SELESAI,
        ]);
    }

    public function test_nama_koleksi_berisi_html_tidak_dirender_di_halaman_detail(): void
    {
        $koleksi = $this->koleksi('*Amonit* <img src=x onerror=alert(1)> [klik](javascript:alert(2))');

        $this->get(route('koleksi.show', ['uuid' => $koleksi->uuid]))
            ->assertOk()
            ->assertSee('<em>Amonit</em>', false)
            ->assertDontSee('<img src=x onerror', false)
            ->assertDontSee('javascript:alert', false);
    }

    public function test_upload_gambar_koleksi_menolak_svg(): void
    {
        $this->seed(ShieldSeeder::class);
        $this->seed(TestingUserSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::where('email', 'superadmin@kageo.id')->firstOrFail());

        $record = $this->koleksi();

        $svg = UploadedFile::fake()->createWithContent(
            'evil.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );

        Livewire::test(EditDataKoleksi::class, ['record' => $record->getRouteKey()])
            ->fillForm(['gambar' => [$svg]])
            ->call('save')
            ->assertHasFormErrors(['gambar']);

        Livewire::test(EditDataKoleksi::class, ['record' => $record->getRouteKey()])
            ->fillForm(['gambar' => [UploadedFile::fake()->image('foto.png')]])
            ->call('save')
            ->assertHasNoFormErrors(['gambar']);
    }

    public function test_per_page_dibatasi_maksimal_48(): void
    {
        $kelompok = KelompokKoleksi::create([
            'name' => 'Batuan',
            'kategori_bmn' => '13.02.05',
            'created_by' => 1,
            'updated_by' => 1,
        ]);
        foreach (range(1, 50) as $i) {
            $this->koleksi("Koleksi {$i}", $kelompok);
        }

        foreach ([KoleksiPage::class, SearchPage::class] as $page) {
            Livewire::withQueryParams(['perPage' => 1000000])
                ->test($page)
                ->assertViewHas('data_koleksi', fn ($paginator) => $paginator->perPage() === 48);
        }
    }

    public function test_jumlah_keranjang_minimal_satu_walau_quantity_dimanipulasi(): void
    {
        $koleksi = $this->koleksi();

        Livewire::test(KoleksiDetailPage::class, ['uuid' => $koleksi->uuid])
            ->set('quantity', -5)
            ->call('addToCart', $koleksi->id);

        $queued = json_decode(Cookie::queued('cart_items')->getValue(), true);

        $this->assertSame(1, $queued[0]['jumlah']);
    }

    public function test_response_membawa_header_keamanan(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'")
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }
}
