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

    #[Url]
    public $perPage = 12;

    public function updatingQ()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function render()
    {
        $koleksiQuery = DataKoleksi::query();

        if (!empty($this->q)) {
            // Pecah query menjadi array kata, buang kata kosong (spasi ganda)
            // agar tidak menghasilkan LIKE '%%' yang cocok ke semua baris,
            // dan batasi jumlah kata agar kompleksitas query tidak meledak.
            $keywords = array_slice(
                array_unique(array_filter(array_map('trim', explode(' ', $this->q)))),
                0,
                6
            );

            // Tambahkan kondisi pencarian untuk setiap kata
            $koleksiQuery->where(function ($query) use ($keywords) {
                foreach ($keywords as $keyword) {
                    $query->orWhereLike('nama_koleksi', '%' . $keyword . '%')
                        ->orWhereLike('deskripsi_koleksi', '%' . $keyword . '%')
                        ->orWhereLike('pulau', '%' . $keyword . '%')
                        ->orWhereLike('alamat', '%' . $keyword . '%')
                        ->orWhereLike('lembar_peta_geologi', '%' . $keyword . '%')
                        ->orWhereLike('kolektor', '%' . $keyword . '%')
                        ->orWhereLike('propinsi', '%' . $keyword . '%')
                        ->orWhereLike('kota', '%' . $keyword . '%');
                }
            });
        }

        $perPageValue = is_numeric($this->perPage) && (int) $this->perPage > 0 ? min((int) $this->perPage, 48) : 12;

        return view('livewire.search-page', [
            'data_koleksi' => $koleksiQuery->paginate($perPageValue),
        ]);
    }
}
