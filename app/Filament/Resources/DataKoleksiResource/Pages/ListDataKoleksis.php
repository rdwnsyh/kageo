<?php

namespace App\Filament\Resources\DataKoleksiResource\Pages;

use App\Filament\Resources\DataKoleksiResource;
use App\Models\KelompokKoleksi;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use illuminate\Database\Eloquent\Builder;

class ListDataKoleksis extends ListRecords
{
    protected static string $resource = DataKoleksiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $tabs = [
            'All' => Tab::make()
                ->modifyQueryUsing(fn($query) => $query->orderBy('id', 'asc')),
        ];

        $kelompokKoleksi = KelompokKoleksi::all();

        foreach ($kelompokKoleksi as $kelompok) {
            $tabs[$kelompok->name] = Tab::make()
                ->modifyQueryUsing(fn($query) => $query
                    ->where('kelompok_koleksi_id', '=', $kelompok->id)
                    ->orderBy('id', 'asc'));
        }

        return $tabs;
    }
}
