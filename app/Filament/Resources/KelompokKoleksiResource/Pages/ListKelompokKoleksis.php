<?php

namespace App\Filament\Resources\KelompokKoleksiResource\Pages;

use App\Filament\Resources\KelompokKoleksiResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListKelompokKoleksis extends ListRecords
{
    protected static string $resource = KelompokKoleksiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
