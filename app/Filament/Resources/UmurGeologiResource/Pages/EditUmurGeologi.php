<?php

namespace App\Filament\Resources\UmurGeologiResource\Pages;

use App\Filament\Resources\UmurGeologiResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUmurGeologi extends EditRecord
{
    protected static string $resource = UmurGeologiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
