<?php

namespace App\Filament\Resources\UmurGeologiResource\Pages;

use App\Filament\Resources\UmurGeologiResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUmurGeologi extends CreateRecord
{
    protected static string $resource = UmurGeologiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
