<?php

namespace App\Livewire;

use App\Models\JenisKoleksi;
use Livewire\Component;

class CategoriesPage extends Component
{
    public function render()
    {
        $jenis_koleksi = JenisKoleksi::where('id', '!=', Null)->get();
        //dd($koleksi);
        return view('livewire.categories-page', [
            'jenis_koleksi' => $jenis_koleksi
        ]);
    }
}
