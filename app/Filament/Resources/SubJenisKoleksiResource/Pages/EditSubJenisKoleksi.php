<?php

namespace App\Filament\Resources\SubJenisKoleksiResource\Pages;

use App\Filament\Resources\SubJenisKoleksiResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSubJenisKoleksi extends EditRecord
{
    protected static string $resource = SubJenisKoleksiResource::class;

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
