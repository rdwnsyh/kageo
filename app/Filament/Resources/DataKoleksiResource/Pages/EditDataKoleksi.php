<?php

namespace App\Filament\Resources\DataKoleksiResource\Pages;

use App\Filament\Resources\DataKoleksiResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDataKoleksi extends EditRecord
{
    protected static string $resource = DataKoleksiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('teruskan_ke_registrar')
                ->label('Teruskan ke Registrar')
                ->icon('heroicon-o-arrow-right-circle')
                ->color('primary')
                ->visible(fn ($record) =>
                    auth()->user()?->can('workflow_teruskan_ke_registrar') &&
                    in_array($record->workflow_status, [
                        \App\Models\DataKoleksi::WORKFLOW_VERIFIKATOR,
                        \App\Models\DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                    ])
                )
                ->requiresConfirmation()
                ->modalHeading('Teruskan ke Registrar?')
                ->action(function ($record) {
                    $record->update([
                        'workflow_status' => \App\Models\DataKoleksi::WORKFLOW_REGISTRAR,
                        'catatan_return'  => null,
                    ]);
                    \Filament\Notifications\Notification::make()
                        ->success()->title('Data diteruskan ke Registrar')->send();
                    $this->redirect(static::getResource()::getUrl('index'));
                }),

            Actions\Action::make('kembalikan_ke_kurator')
                ->label('Kembalikan ke Kurator')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->visible(fn ($record) =>
                    auth()->user()?->can('workflow_kembalikan_ke_kurator') &&
                    in_array($record->workflow_status, [
                        \App\Models\DataKoleksi::WORKFLOW_VERIFIKATOR,
                        \App\Models\DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                    ])
                )
                ->form([
                    \Filament\Forms\Components\Textarea::make('catatan')
                        ->label('Catatan / Alasan Pengembalian ke Kurator')
                        ->required()
                        ->maxLength(500),
                ])
                ->action(function ($record, array $data) {
                    $record->update([
                        'workflow_status' => \App\Models\DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
                        'catatan_return'  => $data['catatan'],
                    ]);
                    \Filament\Notifications\Notification::make()
                        ->warning()->title('Data dikembalikan ke Kurator')->send();
                    $this->redirect(static::getResource()::getUrl('index'));
                }),

            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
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

    protected function beforeSave(): void
    {
        $data = $this->data;

        if ($data['ruang_penyimpanan'] === 'Non Storage') {
            // Reset storage-related fields
            $this->record->storage_id = null;
            $this->record->lantai_id = null;
            $this->record->no_lajur = null;
            $this->record->no_lemari = null;
            $this->record->no_laci = null;
            $this->record->no_slot = null;
        } elseif ($data['ruang_penyimpanan'] === 'Storage') {
            // Reset lokasi field
            $this->record->lokasi = null;
        }
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['ditemukan'] ?? '') === 'Luar Negeri') {
            $data['pulau'] = $data['pulau_luar'] ?? null;
            $data['propinsi'] = $data['propinsi_luar'] ?? null;
            $data['kota'] = $data['kota_luar'] ?? null;
        }

        $data['umur_geologi'] = \App\Models\DataKoleksi::buildUmurGeologiRingkasan(
            $data['umur_geologi_bawah_id'] ?? null,
            $data['umur_geologi_atas_id'] ?? null,
        );

        // Saat Kurator selesai mengedit/mengkurasi data, status otomatis diteruskan ke Verifikator
        if (auth()->user()?->isKurator() || in_array($this->record->workflow_status, [
            \App\Models\DataKoleksi::WORKFLOW_KURATOR,
            \App\Models\DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
        ])) {
            $data['workflow_status'] = \App\Models\DataKoleksi::WORKFLOW_VERIFIKATOR;
            $data['catatan_return'] = null;
        }

        return $data;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (! in_array($data['ruang_penyimpanan'] ?? null, ['Storage', 'Non Storage'])) {
            if (! empty($data['storage_id'])) {
                $data['ruang_penyimpanan'] = 'Storage';
            } elseif (! empty($data['lokasi'])) {
                $data['ruang_penyimpanan'] = 'Non Storage';
            } else {
                $data['ruang_penyimpanan'] = null;
            }
        }

        if (($data['ditemukan'] ?? '') === 'Luar Negeri') {
            $data['pulau_luar'] = $data['pulau'] ?? null;
            $data['propinsi_luar'] = $data['propinsi'] ?? null;
            $data['kota_luar'] = $data['kota'] ?? null;
        }

        return $data;
    }
}
