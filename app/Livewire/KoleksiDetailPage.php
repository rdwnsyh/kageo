<?php

namespace App\Livewire;

use App\Helpers\CartManagement;
use App\Livewire\Partials\Navbar;
use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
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

    public $uuid;

    public $av;

    public function mount($uuid)
    {
        $this->uuid = $uuid;
        $this->av = DataKoleksi::with('kelompokKoleksi')->whereUuid($uuid)->firstOrFail();
    }

    public function addToCart($koleksi_id)
    {
        $total_count = CartManagement::addItemToCart($koleksi_id);
        $this->dispatch('update-cart-count', total_count: $total_count)->to(Navbar::class);

        $this->alert('success', 'Koleksi telah ditambahkan ke daftar pinjam', [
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
        $koleksi = $this->av;

        $query = DataKoleksi::query();

        if (! empty($this->selected_kelompok_koleksi)) {
            $query->whereIn('kelompok_koleksi_id', KelompokKoleksi::whereUuid($this->selected_kelompok_koleksi)->select('id'));
        }

        if (! empty($this->search)) {
            $query->where(function ($q) {
                $q->whereLike('nama_koleksi', '%'.$this->search.'%')
                    ->orWhereLike('no_registrasi', '%'.$this->search.'%')
                    ->orWhereLike('no_inventaris', '%'.$this->search.'%')
                    ->orWhereLike('deskripsi_koleksi', '%'.$this->search.'%');
            });
        }

        $prev = (clone $query)->where('id', '<', $koleksi->id)
            ->orderBy('id', 'desc')
            ->first(['id', 'uuid']);

        $next = (clone $query)->where('id', '>', $koleksi->id)
            ->orderBy('id', 'asc')
            ->first(['id', 'uuid']);

        return view('livewire.koleksi-detail-page', [
            'koleksi' => $koleksi,
            'prev' => $prev,
            'next' => $next,
        ]);
    }
}
