<?php

namespace App\Filament\Resources\DataKoleksiResource\Pages;

use App\Filament\Resources\DataKoleksiResource;
use App\Models\DataKoleksi;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewDataKoleksi extends ViewRecord
{
    protected static string $resource = DataKoleksiResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (($data['ditemukan'] ?? '') === 'Luar Negeri') {
            $data['pulau_luar'] = $data['pulau'] ?? null;
            $data['propinsi_luar'] = $data['propinsi'] ?? null;
            $data['kota_luar'] = $data['kota'] ?? null;
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        $canEditOrDelete = function ($record): bool {
            $user = auth()->user();
            if (! $user) {
                return false;
            }

            if ($user->isSuperAdmin() || $user->hasAnyRole(['Administrator', 'Administrator2', 'Admin Koleksi'])) {
                return true;
            }

            if ($user->isDataEntry()) {
                // Data Entry hanya bisa edit jika status data adalah draft
                return $record->workflow_status === DataKoleksi::WORKFLOW_DRAFT;
            }

            if ($user->isKurator()) {
                // Kurator hanya bisa edit/delete jika data berada di antrian Kurator
                return in_array($record->workflow_status, [
                    DataKoleksi::WORKFLOW_KURATOR,
                    DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
                ]);
            }

            if ($user->isVerifikator()) {
                // Verifikator hanya bisa edit/delete jika data berada di antrian Verifikator
                return in_array($record->workflow_status, [
                    DataKoleksi::WORKFLOW_VERIFIKATOR,
                    DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                ]);
            }

            if ($user->isRegistrar()) {
                return $record->workflow_status === DataKoleksi::WORKFLOW_REGISTRAR;
            }

            return false;
        };

        return [
            // Registrar: approve & terbitkan nomor
            Actions\Action::make('approve_registrar')
                ->label('Approve & Terbitkan Nomor')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn ($record) =>
                    (auth()->user()?->isRegistrar() || auth()->user()?->can('workflow_approve_registrar')) &&
                    $record->workflow_status === DataKoleksi::WORKFLOW_REGISTRAR
                )
                ->modalHeading('🎉 Persetujuan Penerbitan Nomor')
                ->modalDescription('Nomor Registrasi dan Nomor Inventaris berikut di-generate secara otomatis oleh sistem:')
                ->modalSubmitActionLabel('Terbitkan & Simpan')
                ->modalCancelActionLabel('Batal')
                ->form(function ($record) {
                    $noReg = DataKoleksi::generateNextNoRegistrasi();
                    $noInv = DataKoleksi::generateNextNoInventaris($record->kode_koleksi);

                    return [
                        \Filament\Forms\Components\TextInput::make('no_registrasi')
                            ->label('No. Registrasi')
                            ->default($noReg)
                            ->readOnly()
                            ->required(),
                        \Filament\Forms\Components\TextInput::make('no_inventaris')
                            ->label('No. Inventaris')
                            ->default($noInv ?? '-')
                            ->readOnly()
                            ->required(),
                        \Filament\Forms\Components\Textarea::make('catatan')
                            ->label('Catatan Persetujuan (opsional)')
                            ->helperText('Boleh dikosongkan. Bila diisi, catatan tersimpan di riwayat data ini.')
                            ->maxLength(500)
                            ->rows(3),
                    ];
                })
                ->action(function ($record, array $data) {
                    $noReg = $data['no_registrasi'];
                    $noInv = $data['no_inventaris'] === '-' ? null : $data['no_inventaris'];

                    // Pastikan tidak duplikat dengan record lain di DB
                    while (DataKoleksi::where('no_registrasi', $noReg)->where('id', '!=', $record->id)->exists()) {
                        $nextNum = ((int) substr($noReg, 3)) + 1;
                        $noReg = 'MGB' . str_pad($nextNum, 8, '0', STR_PAD_LEFT);
                    }

                    if ($record->kode_koleksi && $noInv) {
                        $prefix = $record->kode_koleksi;
                        while (DataKoleksi::where('no_inventaris', $noInv)->where('id', '!=', $record->id)->exists()) {
                            $numStr = substr($noInv, strlen($prefix));
                            $nextNum = is_numeric($numStr) ? ((int) $numStr + 1) : 1;
                            $noInv = $prefix . str_pad($nextNum, 6, '0', STR_PAD_LEFT);
                        }
                    }

                    $record->moveWorkflowTo(
                        DataKoleksi::WORKFLOW_SELESAI,
                        $data['catatan'] ?? null,
                        [
                            'no_registrasi' => $noReg,
                            'no_inventaris' => $noInv,
                        ],
                    );

                    \Filament\Notifications\Notification::make()
                        ->success()
                        ->title('Data disetujui & nomor berhasil diterbitkan!')
                        ->send();

                    $this->redirect(static::getResource()::getUrl('index'));
                }),

            // Registrar: kembalikan ke verifikator
            Actions\Action::make('kembalikan_ke_verifikator')
                ->label('Kembalikan ke Verifikator')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->visible(fn ($record) =>
                    (auth()->user()?->isRegistrar() || auth()->user()?->can('workflow_kembalikan_ke_verifikator')) &&
                    $record->workflow_status === DataKoleksi::WORKFLOW_REGISTRAR
                )
                ->modalHeading('Kembalikan ke Verifikator?')
                ->modalSubmitActionLabel('Kembalikan')
                ->form([
                    \Filament\Forms\Components\Textarea::make('catatan')
                        ->label('Catatan / Alasan Pengembalian ke Verifikator')
                        ->helperText('Catatan ini tampil untuk Verifikator saat membuka data ini.')
                        ->required()
                        ->maxLength(500)
                        ->rows(3),
                ])
                ->action(function ($record, array $data) {
                    $record->moveWorkflowTo(
                        DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                        $data['catatan'],
                    );
                    \Filament\Notifications\Notification::make()
                        ->warning()->title('Data dikembalikan ke Verifikator')->send();
                    $this->redirect(static::getResource()::getUrl('index'));
                }),

            \App\Filament\Actions\WorkflowTimelineAction::page(),

            Actions\EditAction::make()
                ->visible($canEditOrDelete),
            Actions\DeleteAction::make()
                ->visible($canEditOrDelete),
            Actions\Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->url(static::getResource()::getUrl('index')),
        ];
    }
}
