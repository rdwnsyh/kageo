<?php

namespace App\Livewire;

use App\Helpers\CartManagement;
use App\Models\Koleksi;
use App\Models\Loan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class CheckoutPage extends Component
{
    use WithFileUploads;

    //public $userId;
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
            
            // Get the latest loan number
            $lastLoan = Loan::orderBy('id', 'desc')->first();
            
            if ($lastLoan) {
                // Extract the numeric part from the last loan number
                $lastNumber = (int) substr($lastLoan->number, strrpos($lastLoan->number, '-') + 1);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            // Format nomor peminjaman with the next available number
            $this->nomorPeminjaman = 'LO-' . $userId . '-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);

            $this->tanggalPeminjaman = Carbon::now()->toDateString();
            $this->tanggalMulai = Carbon::now()->addDays(7)->toDateString();
            $this->tanggalSelesai = Carbon::now()->addDays(14)->toDateString();
        }
    }

    public function placeOrder()
    {
        $this->validate([
            'nomorPeminjaman' => 'required',
            'tanggalPeminjaman' => 'required',
            'tanggalMulai' => 'required',
            'tanggalSelesai' => 'required',
            'ktp' => 'required|image|mimes:jpeg,png,jpg|max:20048',
            'surat' => 'required|file|mimes:pdf|max:20048',
        ]);

        $cart_items = CartManagement::getCartItemsFromCookie();

        // Check if the number already exists
        if (Loan::where('number', $this->nomorPeminjaman)->exists()) {
            $lastLoan = Loan::orderBy('id', 'desc')->first();
            $lastNumber = (int) substr($lastLoan->number, strrpos($lastLoan->number, '-') + 1);
            $nextNumber = $lastNumber + 1;
            $this->nomorPeminjaman = 'LO-' . Auth::id() . '-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        }

        // Simpan Gambar KTP dan Surat
        $ktpPath = $this->ktp->store('ktp', 'public');
        $suratPath = $this->surat->store('surat', 'public');

        // Buat loan baru
        $loan = new Loan();
        $loan->user_id = Auth::id();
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

        return redirect()->route('success');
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
