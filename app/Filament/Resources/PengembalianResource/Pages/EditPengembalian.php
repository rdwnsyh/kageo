<?php

namespace App\Filament\Resources\PengembalianResource\Pages;

use App\Filament\Resources\PengembalianResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPengembalian extends EditRecord
{
    protected static string $resource = PengembalianResource::class;

    public function mount(int | string $record): void
    {
        parent::mount($record);

        \Filament\Notifications\Notification::make()
            ->warning()
            ->title('Tidak Dapat Mengedit Data')
            ->body('Data pengembalian bersifat final/read-only dan tidak dapat diedit.')
            ->send();

        $this->redirect($this->getResource()::getUrl('view', ['record' => $record]));
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->url(static::getResource()::getUrl('index')),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load end_date from related loan
        $pengembalian = $this->getRecord();
        if ($pengembalian->loan) {
            $data['end_date'] = $pengembalian->loan->end_date;
        }
        
        return $data;
    }
}
