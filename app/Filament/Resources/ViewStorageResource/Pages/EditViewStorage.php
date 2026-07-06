<?php

namespace App\Filament\Resources\ViewStorageResource\Pages;

use App\Filament\Resources\ViewStorageResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditViewStorage extends EditRecord
{
    protected static string $resource = ViewStorageResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            //Actions\DeleteAction::make(),
        ];
    }
}
