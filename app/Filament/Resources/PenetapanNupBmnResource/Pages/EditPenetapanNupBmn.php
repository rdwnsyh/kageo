<?php

namespace App\Filament\Resources\PenetapanNupBmnResource\Pages;

use App\Filament\Resources\PenetapanNupBmnResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPenetapanNupBmn extends EditRecord
{
    protected static string $resource = PenetapanNupBmnResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->url(static::getResource()::getUrl('index')),
        ];
    }

    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),
            $this->getCancelFormAction(),
        ];
    }

    /**
     * Hanya simpan field nup_bmn — field lain readonly di form
     * tapi kita pastikan tidak ter-overwrite saat save.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Hanya izinkan perubahan nup_bmn
        return ['nup_bmn' => $data['nup_bmn'] ?? null];
    }
}
