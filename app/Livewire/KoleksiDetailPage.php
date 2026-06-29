<?php

namespace App\Livewire;

use App\Helpers\CartManagement;
use App\Livewire\Partials\Navbar;
use App\Models\DataKoleksi;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\Url;
use Livewire\Component;

class KoleksiDetailPage extends Component
{
    use LivewireAlert;

    #[Url]
    public $selected_kelompok_koleksi = [];

    #[Url]
    public $search = '';

    public $id;
    public $av;
    public $quantity = 1;

    public function mount($id)
    {
        $this->id = $id;
        $this->av = DataKoleksi::findOrFail($id);
    }

    public function increaseQty()
    {
        $this->quantity++;
    }

    public function decreaseQty()
    {
        if ($this->quantity > 1) {
            $this->quantity--;
        }
    }

    public function addToCart($koleksi_id)
    {
        $total_count = CartManagement::addItemToCartWithQty($koleksi_id, $this->quantity);
        $this->dispatch('update-cart-count', total_count: $total_count)->to(Navbar::class);

        $this->alert('success', 'Koleksi telah ditambahkan ke keranjang', [
            'position' => 'bottom-end',
            'timer' => 3000,
            'toast' => true,
        ]);
    }

    public function openMedia($type)
    {
        if ($type === 'audio' && $this->av->audio) {
            $this->dispatchBrowserEvent('open-media', ['url' => $this->av->audio]);
        }

        if ($type === 'video' && $this->av->video) {
            $this->dispatchBrowserEvent('open-media', ['url' => $this->av->video]);
        }
    }

    public function render()
    {
        $koleksi = DataKoleksi::findOrFail($this->id);

        $query = DataKoleksi::query();

        if (!empty($this->selected_kelompok_koleksi)) {
            $query->whereIn('kelompok_koleksi_id', (array)$this->selected_kelompok_koleksi);
        }

        if (!empty($this->search)) {
            $query->where(function($q) {
                $q->where('nama_koleksi', 'like', '%' . $this->search . '%')
                  ->orWhere('no_registrasi', 'like', '%' . $this->search . '%')
                  ->orWhere('no_inventaris', 'like', '%' . $this->search . '%')
                  ->orWhere('deskripsi_koleksi', 'like', '%' . $this->search . '%');
            });
        }

        $prev = (clone $query)->where('id', '<', $this->id)
            ->orderBy('id', 'desc')
            ->first();

        $next = (clone $query)->where('id', '>', $this->id)
            ->orderBy('id', 'asc')
            ->first();

        return view('livewire.koleksi-detail-page', [
            'koleksi' => $koleksi,
            'prev' => $prev,
            'next' => $next,
        ]);
    }
}

