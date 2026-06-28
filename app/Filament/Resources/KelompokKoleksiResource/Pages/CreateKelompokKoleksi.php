<?php

namespace App\Filament\Resources\KelompokKoleksiResource\Pages;

use App\Filament\Resources\KelompokKoleksiResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateKelompokKoleksi extends CreateRecord
{
    protected static string $resource = KelompokKoleksiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
