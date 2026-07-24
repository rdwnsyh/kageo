<?php

namespace App\Filament\Resources\SubJenisKoleksiResource\Pages;

use App\Filament\Resources\SubJenisKoleksiResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewSubJenisKoleksi extends ViewRecord
{
    protected static string $resource = SubJenisKoleksiResource::class;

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
