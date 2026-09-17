<?php

namespace Tests\Feature;

use App\Livewire\CheckoutPage;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
