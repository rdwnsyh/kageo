<?php

namespace App\Filament\Resources\PenetapanNupBmnResource\Pages;

use App\Filament\Resources\PenetapanNupBmnResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewPenetapanNupBmn extends ViewRecord
{
    protected static string $resource = PenetapanNupBmnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->url(static::getResource()::getUrl('index')),
        ];
    }
}
