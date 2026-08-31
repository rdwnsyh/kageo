<?php

namespace App\Livewire;

use App\Models\Loan;
use App\Models\Koleksi;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Carbon;
use App\Helpers\CartManagement;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class CheckoutPage extends Component
{
    use WithFileUploads;

    public $nomorPeminjaman;
    public $tanggalPeminjaman;
    public $tanggalMulai;
    public $tanggalSelesai;
    public $ktp;
    public $surat;

    public function mount()
    {
        $cart_items = CartManagement::getCartItemsFromCookie();
        if (count($cart_items) == 0) {
            return redirect('/koleksi');
        } else {
            $userId = Auth::id();

            // Generate nomor peminjaman berdasarkan user
            $this->nomorPeminjaman = $this->generateLoanNumber($userId);

            $this->tanggalPeminjaman = Carbon::now()->toDateString();
            $this->tanggalMulai = Carbon::now()->addDays(7)->toDateString();
            $this->tanggalSelesai = Carbon::now()->addDays(14)->toDateString();
        }
    }

    /**
     * Generate nomor peminjaman berdasarkan user
     */
    private function generateLoanNumber($userId)
    {
        return Loan::generateLoanNumber($userId);
    }

    public function updated($propertyName)
    {
        $this->resetErrorBag($propertyName);
        if (in_array($propertyName, ['ktp', 'surat', 'tanggalMulai', 'tanggalSelesai'])) {
            $rules = [
                'tanggalMulai' => 'required|date|after:today',
                'tanggalSelesai' => 'required|date|after:tanggalMulai',
                'ktp' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
                'surat' => 'required|file|mimes:pdf|max:2048',
            ];
            $this->validateOnly($propertyName, $rules);
        }
    }

    public function placeOrder()
    {
        $this->validate([
            'nomorPeminjaman' => 'required',
            'tanggalPeminjaman' => 'required',
            'tanggalMulai' => 'required|date|after:today',
            'tanggalSelesai' => 'required|date|after:tanggalMulai',
            'ktp' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'surat' => 'required|file|mimes:pdf|max:2048',
        ]);

        $cart_items = CartManagement::getCartItemsFromCookie();
        $userId = Auth::id();

        // Re-generate nomor peminjaman untuk memastikan tidak ada duplikat
        $this->nomorPeminjaman = Loan::generateLoanNumber($userId);

        try {
            // Simpan file KTP dan Surat
            $ktpPath = $this->ktp->store('ktp', 'public');
            $suratPath = $this->surat->store('surat', 'public');

            // Buat loan baru
            $loan = new Loan();
            $loan->user_id = $userId;
            $loan->number = $this->nomorPeminjaman;
            $loan->deskripsi = 'Peminjaman dilakukan akan di proses';
            $loan->loan_date = $this->tanggalPeminjaman;
            $loan->start_date = $this->tanggalMulai;
            $loan->end_date = $this->tanggalSelesai;
            $loan->ktp = $ktpPath;
            $loan->surat = $suratPath;
            $loan->status = 'Baru';
            $loan->notes = 'Peminjaman sedang diproses';
            $loan->save();

            // Simpan loan items
            foreach ($cart_items as $item) {
                $loan->items()->create([
                    'koleksi_id' => $item['koleksi_id'],
                    'nama_koleksi' => $item['nama_koleksi'],
                    'gambar' => $item['gambar'],
                    'jumlah' => $item['jumlah'],
                    'status' => 'Diproses'
                ]);
            }

            // Clear cart dan reset form
            CartManagement::clearCartItems();
            $this->reset(['ktp', 'surat']);

            // Flash message untuk memberitahu user
            session()->flash('success', 'Peminjaman berhasil diajukan dengan nomor: ' . $this->nomorPeminjaman);

            return redirect()->route('success');
        } catch (\Illuminate\Database\UniqueConstraintViolationException|\Illuminate\Database\QueryException $e) {
            Log::warning('Checkout Duplicate Error: ' . $e->getMessage());
            // Re-generate nomor peminjaman baru
            $this->nomorPeminjaman = Loan::generateLoanNumber($userId);
            session()->flash('error', 'Nomor peminjaman sudah ada di sistem. Nomor baru telah di-generate, silakan klik Submit Ulang.');
            return;
        } catch (\Exception $e) {
            // Log error untuk debugging
            Log::error('Checkout Error: ' . $e->getMessage());

            session()->flash('error', 'Terjadi kesalahan saat memproses peminjaman. Silakan periksa kembali data Anda dan klik Submit Ulang.');
            return;
        }
    }

    /**
     * Update tanggal selesai otomatis ketika tanggal mulai berubah
     */
    public function updatedTanggalMulai()
    {
        if ($this->tanggalMulai) {
            // Set tanggal selesai 7 hari setelah tanggal mulai
            $this->tanggalSelesai = Carbon::parse($this->tanggalMulai)->addDays(7)->toDateString();
        }
    }

    public function render()
    {
        $cart_items = CartManagement::getCartItemsFromCookie();
        $grand_total = CartManagement::calculateGrandTotal($cart_items);

        return view('livewire.checkout-page', [
            'cart_items' => $cart_items,
            'grand_total' => $grand_total,
        ]);
    }
}
