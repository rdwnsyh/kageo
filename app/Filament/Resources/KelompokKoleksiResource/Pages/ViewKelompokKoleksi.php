<?php

namespace App\Filament\Resources\KelompokKoleksiResource\Pages;

use App\Filament\Resources\KelompokKoleksiResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewKelompokKoleksi extends ViewRecord
{
    protected static string $resource = KelompokKoleksiResource::class;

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
