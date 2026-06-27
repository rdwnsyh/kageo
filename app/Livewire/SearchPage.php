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

    public function updatingQ()
    {
        $this->resetPage();
    }

    public function render()
    {
        $koleksiQuery = DataKoleksi::query();

        if (!empty($this->q)) {
            // Pecah query menjadi array kata
            $keywords = explode(' ', $this->q);

            // Tambahkan kondisi pencarian untuk setiap kata
            $koleksiQuery->where(function ($query) use ($keywords) {
                foreach ($keywords as $keyword) {
                    $query->orWhere('nama_koleksi', 'like', '%' . $keyword . '%')
                        ->orWhere('deskripsi_koleksi', 'like', '%' . $keyword . '%')
                        ->orWhere('pulau', 'like', '%' . $keyword . '%')
                        ->orWhere('alamat', 'like', '%' . $keyword . '%')
                        ->orWhere('lembar_peta_geologi', 'like', '%' . $keyword . '%')
                        ->orWhere('kolektor', 'like', '%' . $keyword . '%')
                        ->orWhere('propinsi', 'like', '%' . $keyword . '%')
                        ->orWhere('kota', 'like', '%' . $keyword . '%');
                }
            });

            /*$koleksiQuery->where('nama_koleksi', 'like', '%' . $this->q . '%')
                ->orWhere('deskripsi_koleksi', 'like', '%' . $this->q . '%')
                ->orWhere('pulau', 'like', '%' . $this->q . '%')
                ->orWhere('no_inventaris', 'like', '%' . $this->q . '%')
                ->orWhere('kota', 'like', '%' . $this->q . '%')
                ->orWhere('alamat', 'like', '%' . $this->q . '%')
                ->orWhere('peta', 'like', '%' . $this->q . '%')
                ->orWhere('kolektor', 'like', '%' . $this->q . '%')
                ->orWhere('propinsi', 'like', '%' . $this->q . '%');*/
        }

        return view('livewire.search-page', [
            'data_koleksi' => $koleksiQuery->paginate(12),
        ]);
        //dd($data_koleksi);
    }
}
