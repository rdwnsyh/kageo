<?php

namespace App\Filament\Resources\UmurGeologiResource\Pages;

use App\Filament\Resources\UmurGeologiResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewUmurGeologi extends ViewRecord
{
    protected static string $resource = UmurGeologiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->url(static::getResource()::getUrl('index')),
        ];
    }
}
