<?php

namespace App\Filament\Resources\OutboundResource\Pages;

use App\Filament\Resources\OutboundResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateOutbound extends CreateRecord
{
    protected static string $resource = OutboundResource::class;

    protected function getFormActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
