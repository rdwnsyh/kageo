<?php

namespace App\Livewire;

use App\Models\DataKoleksi;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class SearchPage extends Component
{
    use WithPagination;

    #[Url]
    public $q = '';

    public function render()
    {
        $koleksiQuery = DataKoleksi::query();

        if (!empty($this->q)) {
            $koleksiQuery->where('nama_koleksi', 'like', '%' . $this->q . '%')
                ->orWhere('deskripsi_koleksi', 'like', '%' . $this->q . '%')
                ->orWhere('pulau', 'like', '%' . $this->q . '%')
                ->orWhere('no_inventaris', 'like', '%' . $this->q . '%')
                ->orWhere('kota', 'like', '%' . $this->q . '%')
                ->orWhere('alamat', 'like', '%' . $this->q . '%')
                ->orWhere('peta', 'like', '%' . $this->q . '%')
                ->orWhere('kolektor', 'like', '%' . $this->q . '%')
                ->orWhere('propinsi', 'like', '%' . $this->q . '%');
        }

        return view('livewire.search-page', [
            'data_koleksi' => $koleksiQuery->paginate(12),
        ]);
        //dd($data_koleksi);
    }
}
