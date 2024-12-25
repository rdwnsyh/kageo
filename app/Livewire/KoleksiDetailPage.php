<?php

namespace App\Livewire;

use App\Helpers\CartManagement;
use App\Livewire\Partials\Navbar;
use App\Models\DataKoleksi;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;

class KoleksiDetailPage extends Component
{
    use LivewireAlert;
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
        return view('livewire.koleksi-detail-page', [
            'koleksi' => DataKoleksi::where('id', $this->id)->firstOrFail(),
        ]);
    }
}
