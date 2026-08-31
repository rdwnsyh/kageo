<?php

namespace App\Livewire;

use App\Helpers\CartManagement;
use App\Livewire\Partials\Navbar;
use App\Models\DataKoleksi;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use Illuminate\Container\Attributes\Log as AttributesLog;
use Illuminate\Support\Facades\Log;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use phpDocumentor\Reflection\Types\Null_;

class KoleksiPage extends Component
{
    use LivewireAlert;
    use WithPagination;

    #[Url]
    public $selected_kelompok_koleksi = [];

    #[Url]
    public $search = '';

    #[Url]
    public $perPage = 9;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingSelectedKelompokKoleksi()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->reset(['selected_kelompok_koleksi', 'search', 'perPage']);
        $this->resetPage();
    }

    public function addToCart($koleksi_id)
    {
        $total_count = CartManagement::addItemToCart($koleksi_id);
        $this->dispatch('update-cart-count', total_count: $total_count)->to(Navbar::class);

        $this->alert('success', 'Koleksi telah ditambahkan ke keranjang', [
            'position' => 'bottom-end',
            'timer' => 3000,
            'toast' => true,
        ]);
    }

    public function render()
    {
        $koleksiQuery = DataKoleksi::query();
        //dd($koleksi);

        if (!empty($this->selected_kelompok_koleksi)) {
            $koleksiQuery->whereIn('kelompok_koleksi_id', $this->selected_kelompok_koleksi);
        }

        if (!empty($this->search)) {
            $koleksiQuery->where(function($query) {
                $query->whereLike('nama_koleksi', '%' . $this->search . '%')
                      ->orWhereLike('no_registrasi', '%' . $this->search . '%')
                      ->orWhereLike('no_inventaris', '%' . $this->search . '%')
                      ->orWhereLike('deskripsi_koleksi', '%' . $this->search . '%');
            });
        }

        $perPageValue = is_numeric($this->perPage) && (int) $this->perPage > 0 ? (int) $this->perPage : 9;

        return view('livewire.koleksi-page', [
            'data_koleksi' => $koleksiQuery->paginate($perPageValue),
            'kelompok_koleksis' => KelompokKoleksi::all(['id', 'name']),
        ]);
    }
}
