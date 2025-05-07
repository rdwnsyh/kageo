<?php

namespace App\Livewire;

use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use Livewire\Component;

class CategoriesPage extends Component
{
    public function render()
    {
        $kelompok_koleksi = KelompokKoleksi::where('id', '!=', null)
            ->get()
            ->map(function ($item) {
                // Pastikan gambar adalah string sebelum di-encode
                if (isset($item->gambar)) {
                    $item->gambar = is_resource($item->gambar) 
                        ? stream_get_contents($item->gambar) 
                        : $item->gambar;
                }
                return $item;
            });

        return view('livewire.categories-page', [
            'kelompok_koleksi' => $kelompok_koleksi
        ]);
    }
}