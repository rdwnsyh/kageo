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
            // Buat nomor peminjaman default
            //$this->nomorPeminjaman = 'LO-' . random_int(100000, 9999999);

            $userId = Auth::id();
            $lastNomor = Loan::where('user_id', $userId)->count('id'); // Ambil nomor urut terakhir
            $nextNomor = $lastNomor ? $lastNomor + 1 : 1; // Jika tidak ada data, mulai dari 1
            // Format nomor peminjaman
            $this->nomorPeminjaman = 'LO-' . $userId . '-' . str_pad($nextNomor, 6, '0', STR_PAD_LEFT); // Gabungkan user_id dan nomor urut

            $this->tanggalPeminjaman = Carbon::now()->toDateString(); // Format YYYY-MM-DD
            $this->tanggalMulai = Carbon::now()->addDays(7)->toDateString();  // default tanggal mulai hari ini
            $this->tanggalSelesai = Carbon::now()->addDays(14)->toDateString(); // default tanggal selesai hari ini
        }
    }

    public function placeOrder()
    {
        //$userId = Auth::id();
        //$surat = $this->surat;
        //dd($surat);
        // Debug untuk melihat nilai file
        //dd($this->ktp, $this->surat); // Tambahkan ini untuk melihat data yang diterima

        $this->validate([
            'nomorPeminjaman' => 'required',
            'tanggalPeminjaman' => 'required',
            'tanggalMulai' => 'required',
            'tanggalSelesai' => 'required',
            'ktp' => 'required|image|mimes:jpeg,png,jpg|max:20048', // Validasi untuk KTP
            'surat' => 'required|file|mimes:pdf|max:20048', // Validasi untuk surat
        ]);

        $cart_items = CartManagement::getCartItemsFromCookie();

        $line_items = [];

        // Simpan Gambar KTP
        $ktpPath = $this->ktp->store('ktp', 'public'); // Menyimpan di public/storage/ktp/

        // Simpan Surat
        $suratPath = $this->surat->store('surat', 'public'); // Menyimpan di public/storage/surat/

        foreach ($cart_items as $item) {
            $line_items[] = [
                'item_data' => [
                    'koleksi_data' => [
                        'nama_koleksi' => $item['nama_koleksi'],
                    ]
                ],
                'jumlah' => $item['jumlah'],
            ];
            $userId = Auth::id();
            //$userName = Auth::name();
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
            //$loan->grand_total = CartManagement::calculateGrandTotal($cart_items);

            $redirect_url = '';

            $redirect_url = route('success');
            $loan->save();

            $loan->items()->createMany($cart_items);
            CartManagement::clearCartItems();
            return redirect($redirect_url);

            $this->reset(['ktp', 'surat']);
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
