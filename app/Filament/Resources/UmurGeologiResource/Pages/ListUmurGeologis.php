<?php

namespace App\Filament\Resources\UmurGeologiResource\Pages;

use App\Filament\Resources\UmurGeologiResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListUmurGeologis extends ListRecords
{
    protected static string $resource = UmurGeologiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
