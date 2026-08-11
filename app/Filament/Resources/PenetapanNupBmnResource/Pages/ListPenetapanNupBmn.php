<?php

namespace App\Filament\Resources\PenetapanNupBmnResource\Pages;

use App\Filament\Resources\PenetapanNupBmnResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPenetapanNupBmn extends ListRecords
{
    protected static string $resource = PenetapanNupBmnResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
