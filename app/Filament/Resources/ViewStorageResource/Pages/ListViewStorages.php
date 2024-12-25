<?php

namespace App\Filament\Resources\ViewStorageResource\Pages;

//use App\Filament\Resources\ViewStorageResource;
use App\Filament\Resources\DataKoleksiResource;
//use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use illuminate\Database\Eloquent\Builder;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;

class ListViewStorages extends ListRecords
{
    protected static string $resource = DataKoleksiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //Actions\CreateAction::make(),
        ];
    }

    /*public function getTabs(): array
    {
        return [
            'All' => Tab::make(),
            'Sumber Daya Geologi' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query) => $query->where('jenis_koleksi_id', '=', '1')),
            'Batuan' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query) => $query->where('jenis_koleksi_id', '=', '2')),
            'Fosil' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query) => $query->where('jenis_koleksi_id', '=', '3')),
        ];
    }*/

    /*public function table(Table $table): Table
    {
        return $table
            ->filters([
                // ...
            ], layout: FiltersLayout::AboveContent);
    }*/
}
