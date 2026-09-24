<?php

namespace App\Livewire;

use App\Helpers\CartManagement;
use App\Models\Loan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithFileUploads;

class CheckoutPage extends Component
{
    use WithFileUploads;

    public $nomorPeminjaman;

    public $tanggalPeminjaman;

    public $tanggalMulai;

    public $tanggalSelesai;

    public $lokasiPeminjaman;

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
            $this->tanggalMulai = Carbon::now()->addDays(1)->toDateString();
            $this->tanggalSelesai = Carbon::now()->addDays(8)->toDateString();
        }
    }

    /**
     * Generate nomor peminjaman berdasarkan user
     */
    private function generateLoanNumber($userId)
    {
        return Loan::generateLoanNumber($userId);
    }

    public function rules()
    {
        return [
            'nomorPeminjaman' => 'required',
            'tanggalPeminjaman' => 'required|date',
            'tanggalMulai' => 'required|date|after_or_equal:today',
            'tanggalSelesai' => 'required|date|after:tanggalMulai',
            'lokasiPeminjaman' => 'required|string|max:255',
            'ktp' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'surat' => 'required|file|mimes:pdf|max:2048',
        ];
    }

    public function messages()
    {
        return [
            'tanggalMulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggalMulai.date' => 'Format tanggal mulai tidak valid.',
            'tanggalMulai.after_or_equal' => 'Tanggal mulai tidak boleh kurang dari hari ini.',
            'tanggalSelesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggalSelesai.date' => 'Format tanggal selesai tidak valid.',
            'tanggalSelesai.after' => 'Tanggal selesai tidak boleh kurang dari atau sama dengan tanggal mulai.',
            'lokasiPeminjaman.required' => 'Lokasi peminjaman wajib diisi.',
            'lokasiPeminjaman.max' => 'Lokasi peminjaman maksimal 255 karakter.',
            'ktp.required' => 'Gambar KTP wajib diunggah.',
            'ktp.image' => 'File KTP harus berupa gambar.',
            'ktp.mimes' => 'Format KTP harus JPEG, PNG, JPG, atau WEBP.',
            'ktp.max' => 'Ukuran file KTP maksimal 2MB.',
            'surat.required' => 'Surat permohonan wajib diunggah.',
            'surat.file' => 'Surat permohonan harus berupa file PDF.',
            'surat.mimes' => 'Format surat permohonan harus PDF.',
            'surat.max' => 'Ukuran file surat permohonan maksimal 2MB.',
        ];
    }

    public function updated($propertyName)
    {
        $this->resetErrorBag($propertyName);
        if (in_array($propertyName, ['ktp', 'surat', 'tanggalMulai', 'tanggalSelesai'])) {
            $this->validateOnly($propertyName);
        }
    }

    /**
     * Update tanggal selesai otomatis ketika tanggal mulai berubah
     */
    public function updatedTanggalMulai($value)
    {
        if ($value) {
            // Set tanggal selesai 7 hari setelah tanggal mulai secara otomatis
            $this->tanggalSelesai = Carbon::parse($value)->addDays(7)->toDateString();
            $this->resetErrorBag(['tanggalMulai', 'tanggalSelesai']);
            $this->validateOnly('tanggalMulai');
            $this->validateOnly('tanggalSelesai');
        }
    }

    /**
     * Validasi tanggal selesai ketika diubah manual oleh user
     */
    public function updatedTanggalSelesai($value)
    {
        if ($value) {
            $this->validateOnly('tanggalSelesai');
        }
    }

    public function placeOrder()
    {
        $this->validate();

        $cart_items = CartManagement::getCartItemsFromCookie();
        $userId = Auth::id();

        // Re-generate nomor peminjaman untuk memastikan tidak ada duplikat
        $this->nomorPeminjaman = Loan::generateLoanNumber($userId);

        try {
            // Simpan file KTP dan Surat
            $ktpPath = $this->ktp->store('ktp', 'public');
            $suratPath = $this->surat->store('surat', 'public');

            // Loan dan item-nya disimpan dalam satu transaksi agar kegagalan
            // menyimpan item tidak meninggalkan loan tanpa item (dan nomor terpakai).
            DB::transaction(function () use ($userId, $ktpPath, $suratPath, $cart_items) {
                $loan = new Loan;
                $loan->user_id = $userId;
                $loan->number = $this->nomorPeminjaman;
                $loan->deskripsi = 'Peminjaman dilakukan akan di proses';
                $loan->loan_date = $this->tanggalPeminjaman;
                $loan->start_date = $this->tanggalMulai;
                $loan->end_date = $this->tanggalSelesai;
                $loan->lokasi_peminjaman = trim($this->lokasiPeminjaman);
                $loan->ktp = $ktpPath;
                $loan->surat = $suratPath;
                $loan->status = 'Baru';
                $loan->notes = 'Peminjaman sedang diproses';
                $loan->save();

                foreach ($cart_items as $item) {
                    $loan->items()->create([
                        'koleksi_id' => $item['koleksi_id'],
                        'nama_koleksi' => $item['nama_koleksi'],
                        'gambar' => $item['gambar'],
                        'jumlah' => $item['jumlah'],
                        'status' => 'Diproses',
                    ]);
                }
            });

            // Clear cart dan reset form
            CartManagement::clearCartItems();
            $this->reset(['ktp', 'surat']);

            // Flash message untuk memberitahu user
            session()->flash('success', 'Peminjaman berhasil diajukan dengan nomor: '.$this->nomorPeminjaman);

            return redirect()->route('success');
        } catch (UniqueConstraintViolationException $e) {
            Log::warning('Checkout Duplicate Error: '.$e->getMessage());
            // Re-generate nomor peminjaman baru
            $this->nomorPeminjaman = Loan::generateLoanNumber($userId);
            session()->flash('error', 'Nomor peminjaman sudah ada di sistem. Nomor baru telah di-generate, silakan klik Submit Ulang.');

            return;
        } catch (\Exception $e) {
            // Log error untuk debugging
            Log::error('Checkout Error: '.$e->getMessage());

            session()->flash('error', 'Terjadi kesalahan saat memproses peminjaman. Silakan periksa kembali data Anda dan klik Submit Ulang.');

            return;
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
