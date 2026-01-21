<?php

namespace App\Filament\Resources\ViewStorageResource\Pages;

use App\Filament\Resources\ViewStorageResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewViewStorage extends ViewRecord
{
    protected static string $resource = ViewStorageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //Actions\EditAction::make(),
        ];
    }
}
