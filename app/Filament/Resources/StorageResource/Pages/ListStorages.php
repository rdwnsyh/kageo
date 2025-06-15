<?php

namespace App\Filament\Resources\StorageResource\Pages;

use App\Filament\Resources\StorageResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListStorages extends ListRecords
{
    protected static string $resource = StorageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),
            'storage' => Tab::make('Storage')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('ruang_penyimpanan', '=', 'Storage')),
            'non_storage' => Tab::make('Non Storage')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('ruang_penyimpanan', '=', 'Non Storage')),
        ];
    }
}
