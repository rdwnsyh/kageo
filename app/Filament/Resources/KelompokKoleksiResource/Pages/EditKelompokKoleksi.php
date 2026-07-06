<?php

namespace App\Filament\Resources\KelompokKoleksiResource\Pages;

use App\Filament\Resources\KelompokKoleksiResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditKelompokKoleksi extends EditRecord
{
    protected static string $resource = KelompokKoleksiResource::class;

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
