<?php

namespace Tests\Feature;

use App\Livewire\CheckoutPage;
use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LoanLokasiPeminjamanTest extends TestCase
{
    use RefreshDatabase;

    public function test_lokasi_peminjaman_tersimpan_di_loan(): void
    {
        $user = User::factory()->create();

        $loan = Loan::create([
            'user_id' => $user->id,
            'number' => 'PJM-TEST-001',
            'loan_date' => now(),
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(8),
            'lokasi_peminjaman' => 'Laboratorium Geologi ITB, Bandung',
            'ktp' => 'ktp/a.jpg',
            'surat' => 'surat/a.pdf',
            'status' => 'Baru',
        ]);

        $this->assertSame('Laboratorium Geologi ITB, Bandung', $loan->fresh()->lokasi_peminjaman);
    }

    public function test_checkout_mewajibkan_lokasi_peminjaman(): void
    {
        $this->actingAs(User::factory()->create());

        $cart = json_encode([['koleksi_id' => 1, 'nama_koleksi' => 'Fosil', 'gambar' => null, 'jumlah' => 1]]);

        Livewire::withCookie('cart_items', $cart)
            ->test(CheckoutPage::class)
            ->assertSee('Lokasi Peminjaman')
            ->set('lokasiPeminjaman', '')
            ->call('placeOrder')
            ->assertHasErrors(['lokasiPeminjaman' => 'required']);
    }

    public function test_checkout_berhasil_untuk_nama_koleksi_panjang(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user);

        $kelompok = KelompokKoleksi::create([
            'name' => 'Moluska',
            'kategori_bmn' => '13.02.05',
            'created_by' => 1,
            'updated_by' => 1,
        ]);
        $nama = 'Trigonostoma (Scalptia) atjehense Oostingh';
        $koleksi = DataKoleksi::create([
            'no_awal' => 'TEST001',
            'nama_koleksi' => $nama,
            'kode_koleksi' => 'MOL',
            'kelompok_koleksi_id' => $kelompok->id,
        ]);

        $cart = json_encode([['koleksi_id' => $koleksi->id, 'nama_koleksi' => $nama, 'gambar' => 'x.jpg', 'jumlah' => 1]]);

        Livewire::withCookie('cart_items', $cart)
            ->test(CheckoutPage::class)
            ->set('lokasiPeminjaman', 'Lab ITB')
            ->set('ktp', UploadedFile::fake()->image('ktp.jpg'))
            ->set('surat', UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'))
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertRedirect(route('success'));

        $loan = Loan::where('user_id', $user->id)->sole();
        $this->assertSame($nama, $loan->items()->sole()->nama_koleksi);
    }
}
