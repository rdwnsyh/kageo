<?php

namespace App\Livewire;

use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use Livewire\Component;

class CategoriesPage extends Component
{
    public function render()
    {
        $kelompok_koleksi = KelompokKoleksi::where('id', '!=', Null)->get();
        //dd($koleksi);
        return view('livewire.categories-page', [
            'kelompok_koleksi' => $kelompok_koleksi
        ]);
    }
}
