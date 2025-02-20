<?php

namespace App\Filament\Resources\DataKoleksiResource\Pages;

use App\Filament\Resources\DataKoleksiResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use illuminate\Database\Eloquent\Builder;
/*use App\Filament\Exports\DataKoleksiExporter;
use App\Filament\Imports\DataKoleksiImporter;
use Filament\Tables\Actions\ExportAction;
use Filament\Tables\Actions\ExportBulkAction;
use Filament\Tables\Actions\ImportAction;*/
//use App\Filament\Resources\DataKoleksiResource\Pages\Action\ImportAction;

class ListDataKoleksis extends ListRecords
{
    protected static string $resource = DataKoleksiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
            /*Actions\ImportAction::make()->importer(DataKoleksiImporter::class)
                ->label('Import CSV')
                ->icon('heroicon-m-arrow-down-tray')
                ->Button()
                ->color('primary'),
            Actions\ExportAction::make()->exporter(DataKoleksiExporter::class)
                ->label('Export CSV')
                ->icon('heroicon-m-arrow-up-tray')
                ->Button()
                ->color('primary'),*/
        ];
    }

    public function getTabs(): array
    {
        return [
            'All' => Tab::make(),
            'Sumber Daya Geologi' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query) => $query->where('kelompok_koleksi_id', '=', '1')),
            'Batuan' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query) => $query->where('kelompok_koleksi_id', '=', '2')),
            'Fosil' => Tab::make()
                ->modifyQueryUsing(fn(Builder $query) => $query->where('kelompok_koleksi_id', '=', '3')),
        ];
    }
}
