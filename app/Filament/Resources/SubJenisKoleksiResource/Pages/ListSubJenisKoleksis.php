<?php

namespace App\Filament\Resources\SubJenisKoleksiResource\Pages;

use App\Filament\Resources\SubJenisKoleksiResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSubJenisKoleksis extends ListRecords
{
    protected static string $resource = SubJenisKoleksiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
