<?php

namespace App\Filament\Resources\DataKoleksiResource\Pages;

use App\Filament\Actions\WorkflowTimelineAction;
use App\Filament\Resources\DataKoleksiResource;
use App\Models\DataKoleksi;
use Filament\Actions;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\Rules\RequiredIf;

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
            // Kurator: teruskan ke verifikator
            Actions\Action::make('teruskan_ke_verifikator')
                ->label('Teruskan ke Verifikator')
                ->icon('heroicon-o-paper-airplane')
                ->color('info')
                ->visible(fn ($record) => (auth()->user()?->isKurator() || auth()->user()?->can('workflow_teruskan_ke_verifikator')) &&
                    in_array($record->workflow_status, [
                        DataKoleksi::WORKFLOW_KURATOR,
                        DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
                        DataKoleksi::WORKFLOW_DRAFT,
                    ])
                )
                ->modalHeading('Teruskan ke Verifikator?')
                ->modalDescription(fn () => $this->isFormDirty()
                    ? 'Terdapat perubahan data pada form. Perubahan akan ikut disimpan sebelum data diteruskan.'
                    : 'Data akan diteruskan ke antrian Verifikator.')
                ->modalSubmitActionLabel('Teruskan')
                ->form([
                    Textarea::make('catatan')
                        ->label('Catatan untuk Verifikator (opsional)')
                        ->helperText('Boleh dikosongkan. Bila diisi, catatan tampil saat Verifikator membuka data ini.')
                        ->maxLength(500)
                        ->rows(3),
                ])
                ->action(function ($record, array $data) {
                    if ($this->isFormDirty()) {
                        $this->save(shouldRedirect: false);
                    }
                    $this->record->moveWorkflowTo(
                        DataKoleksi::WORKFLOW_VERIFIKATOR,
                        $data['catatan'] ?? null,
                    );
                    Notification::make()
                        ->success()->title('Data berhasil diteruskan ke Verifikator')->send();
                    $this->redirect(static::getResource()::getUrl('index'));
                }),

            // Verifikator: kembalikan ke kurator
            Actions\Action::make('kembalikan_ke_kurator')
                ->label('Kembalikan ke Kurator')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->visible(fn ($record) => (auth()->user()?->isVerifikator() || auth()->user()?->can('workflow_kembalikan_ke_kurator')) &&
                    in_array($record->workflow_status, [
                        DataKoleksi::WORKFLOW_VERIFIKATOR,
                        DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                        DataKoleksi::WORKFLOW_KURATOR,
                    ])
                )
                ->modalHeading('Kembalikan ke Kurator?')
                ->modalSubmitActionLabel('Kembalikan')
                ->form([
                    Textarea::make('catatan')
                        ->label('Catatan / Alasan Pengembalian ke Kurator')
                        ->helperText('Catatan ini tampil untuk Kurator saat membuka data ini.')
                        ->required()
                        ->maxLength(500)
                        ->rows(3),
                ])
                ->action(function ($record, array $data) {
                    $record->moveWorkflowTo(
                        DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
                        $data['catatan'],
                    );
                    Notification::make()
                        ->warning()->title('Data dikembalikan ke Kurator')->send();
                    $this->redirect(static::getResource()::getUrl('index'));
                }),

            // Registrar: kembalikan ke verifikator
            Actions\Action::make('kembalikan_ke_verifikator')
                ->label('Kembalikan ke Verifikator')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->visible(fn ($record) => (auth()->user()?->isRegistrar() || auth()->user()?->can('workflow_kembalikan_ke_verifikator')) &&
                    $record->workflow_status === DataKoleksi::WORKFLOW_REGISTRAR
                )
                ->modalHeading('Kembalikan ke Verifikator?')
                ->modalSubmitActionLabel('Kembalikan')
                ->form([
                    Textarea::make('catatan')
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
                    Notification::make()
                        ->warning()->title('Data dikembalikan ke Verifikator')->send();
                    $this->redirect(static::getResource()::getUrl('index'));
                }),

            WorkflowTimelineAction::page(),

            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
            Actions\Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->url(static::getResource()::getUrl('index')),
        ];
    }

    public function simpanKeKuratorAction(): Actions\Action
    {
        return Actions\Action::make('simpanKeKurator')
            ->modalHeading('Simpan & Teruskan ke Kurator?')
            ->modalDescription(fn () => $this->isFormDirty()
                ? 'Terdapat perubahan data pada form. Perubahan akan ikut disimpan sebelum data diteruskan ke Kurator.'
                : 'Data akan disimpan dan diteruskan ke antrian Kurator.')
            ->modalSubmitActionLabel('Simpan & Teruskan')
            ->modalCancelActionLabel('Batal')
            ->form([
                Textarea::make('catatan')
                    ->label('Catatan untuk Kurator (opsional)')
                    ->helperText('Boleh dikosongkan. Bila diisi, catatan tampil saat Kurator membuka data ini.')
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->action(function (array $data) {
                $this->record->workflowCatatan = filled($data['catatan'] ?? null)
                    ? trim($data['catatan'])
                    : null;
                $this->targetWorkflowStatus = DataKoleksi::WORKFLOW_KURATOR;
                $this->save();
            });
    }

    public function simpanKeVerifikatorAction(): Actions\Action
    {
        return Actions\Action::make('simpanKeVerifikator')
            ->modalHeading('Simpan & Teruskan ke Verifikator?')
            ->modalDescription(fn () => $this->isFormDirty()
                ? 'Terdapat perubahan data pada form. Perubahan akan ikut disimpan sebelum data diteruskan ke Verifikator.'
                : 'Data akan disimpan dan diteruskan ke antrian Verifikator.')
            ->modalSubmitActionLabel('Simpan & Teruskan')
            ->modalCancelActionLabel('Batal')
            ->form([
                Textarea::make('catatan')
                    ->label('Catatan untuk Verifikator (opsional)')
                    ->helperText('Boleh dikosongkan. Bila diisi, catatan tampil saat Verifikator membuka data ini.')
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->action(function (array $data) {
                if ($this->isFormDirty()) {
                    $this->save(shouldRedirect: false);
                }
                $this->record->moveWorkflowTo(
                    DataKoleksi::WORKFLOW_VERIFIKATOR,
                    $data['catatan'] ?? null,
                );
                Notification::make()
                    ->success()->title('Data berhasil disimpan dan diteruskan ke Verifikator')->send();
                $this->redirect(static::getResource()::getUrl('index'));
            });
    }

    public function simpanKeRegistrarAction(): Actions\Action
    {
        return Actions\Action::make('simpanKeRegistrar')
            ->modalHeading('Simpan & Teruskan ke Registrar?')
            ->modalDescription(fn () => $this->isFormDirty()
                ? 'Terdapat perubahan data pada form. Perubahan akan ikut disimpan sebelum data diteruskan ke Registrar.'
                : 'Data akan disimpan dan diteruskan ke antrian Penetapan & Registrasi.')
            ->modalSubmitActionLabel('Simpan & Teruskan')
            ->modalCancelActionLabel('Batal')
            ->form([
                Textarea::make('catatan')
                    ->label('Catatan untuk Registrar (opsional)')
                    ->helperText('Boleh dikosongkan. Bila diisi, catatan tampil saat Registrar membuka data ini.')
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->action(function (array $data) {
                if ($this->isFormDirty()) {
                    $this->save(shouldRedirect: false);
                }
                $this->record->moveWorkflowTo(
                    DataKoleksi::WORKFLOW_REGISTRAR,
                    $data['catatan'] ?? null,
                );
                Notification::make()
                    ->success()->title('Data berhasil disimpan dan diteruskan ke Registrar')->send();
                $this->redirect(static::getResource()::getUrl('index'));
            });
    }

    public function simpanDanTerbitkanNomorAction(): Actions\Action
    {
        return Actions\Action::make('simpanDanTerbitkanNomor')
            ->visible(fn () => (auth()->user()?->isRegistrar() || auth()->user()?->can('workflow_approve_registrar') || auth()->user()?->hasAnyRole(['super_admin', 'Administrator']))
                && $this->record->workflow_status === DataKoleksi::WORKFLOW_REGISTRAR)
            ->modalHeading('Simpan & Terbitkan Nomor Data?')
            ->modalDescription(fn () => ($this->isFormDirty()
                ? 'Perubahan pada form akan ikut disimpan. '
                : '')
                .'Nomor Registrasi dan Nomor Inventaris akan diterbitkan otomatis oleh sistem, lalu data ditandai selesai.')
            ->modalSubmitActionLabel('Simpan & Terbitkan')
            ->modalCancelActionLabel('Batal')
            ->form([
                Textarea::make('catatan')
                    ->label('Catatan Persetujuan (opsional)')
                    ->helperText('Boleh dikosongkan. Bila diisi, catatan tersimpan di riwayat data ini.')
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->action(function (array $data) {
                if ($this->isFormDirty()) {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                }
                $this->record->terbitkanNomor($data['catatan'] ?? null);
                Notification::make()
                    ->success()
                    ->title('Data disimpan & nomor berhasil diterbitkan')
                    ->body("No. Registrasi: {$this->record->no_registrasi}"
                        .($this->record->no_inventaris ? " · No. Inventaris: {$this->record->no_inventaris}" : ''))
                    ->send();
                $this->redirect(static::getResource()::getUrl('index'));
            });
    }

    public ?string $targetWorkflowStatus = null;

    public bool $isSavingDraft = false;

    /**
     * Tombol "Update Draft" hanya untuk Data Entry, dan hanya selama data
     * masih berstatus draft.
     */
    public function canUpdateDraft(): bool
    {
        return (bool) auth()->user()?->isDataEntry()
            && $this->record->workflow_status === DataKoleksi::WORKFLOW_DRAFT;
    }

    public function saveWithStatus(string $status): void
    {
        abort_if($status !== 'kurator' && ! $this->canUpdateDraft(), 403);

        $this->targetWorkflowStatus = $status === 'kurator'
            ? DataKoleksi::WORKFLOW_KURATOR
            : DataKoleksi::WORKFLOW_DRAFT;

        $this->isSavingDraft = ($this->targetWorkflowStatus === DataKoleksi::WORKFLOW_DRAFT);

        $this->save();
    }

    public function validate($rules = null, $messages = [], $attributes = []): array
    {
        if ($this->isSavingDraft || $this->targetWorkflowStatus === DataKoleksi::WORKFLOW_DRAFT) {
            if (is_array($rules)) {
                $rules = $this->stripRequiredRules($rules);
            }
        }

        return parent::validate($rules, $messages, $attributes);
    }

    public function validateOnly($field, $rules = null, $messages = [], $attributes = [], $dataOverrides = [])
    {
        if ($this->isSavingDraft || $this->targetWorkflowStatus === DataKoleksi::WORKFLOW_DRAFT) {
            if (is_array($rules)) {
                $rules = $this->stripRequiredRules($rules);
            }
        }

        return parent::validateOnly($field, $rules, $messages, $attributes, $dataOverrides);
    }

    protected function stripRequiredRules(array $rules): array
    {
        $newRules = [];
        foreach ($rules as $field => $fieldRules) {
            if (is_array($fieldRules)) {
                $filtered = array_filter($fieldRules, function ($rule) {
                    if (is_string($rule)) {
                        return ! (
                            $rule === 'required' ||
                            str_starts_with($rule, 'required_if') ||
                            str_starts_with($rule, 'required_with') ||
                            str_starts_with($rule, 'required_unless')
                        );
                    }
                    if ($rule instanceof RequiredIf) {
                        return false;
                    }

                    return true;
                });
                $newRules[$field] = array_values($filtered);
                if (empty($newRules[$field]) || ! in_array('nullable', $newRules[$field])) {
                    $newRules[$field][] = 'nullable';
                }
            } elseif (is_string($fieldRules)) {
                $parts = explode('|', $fieldRules);
                $filtered = array_filter($parts, function ($r) {
                    return ! (
                        $r === 'required' ||
                        str_starts_with($r, 'required_if') ||
                        str_starts_with($r, 'required_with') ||
                        str_starts_with($r, 'required_unless')
                    );
                });
                if (! in_array('nullable', $filtered)) {
                    $filtered[] = 'nullable';
                }
                $newRules[$field] = implode('|', $filtered);
            } else {
                $newRules[$field] = $fieldRules;
            }
        }

        return $newRules;
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return $this->targetWorkflowStatus === DataKoleksi::WORKFLOW_KURATOR
            ? 'Data berhasil diperbarui dan diteruskan ke Kurator'
            : 'Draft berhasil diperbarui';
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

        unset($data['pulau_luar'], $data['propinsi_luar'], $data['kota_luar']);

        $data['umur_geologi'] = DataKoleksi::buildUmurGeologiRingkasan(
            $data['umur_geologi_bawah_id'] ?? null,
            $data['umur_geologi_atas_id'] ?? null,
        );

        if ($this->targetWorkflowStatus) {
            $data['workflow_status'] = $this->targetWorkflowStatus;
            if ($this->targetWorkflowStatus === DataKoleksi::WORKFLOW_KURATOR) {
                $data['catatan_return'] = null;
            }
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

    public array $initialFormState = [];

    protected function afterFill(): void
    {
        $this->initialFormState = $this->data;
    }

    protected function isFormDirty(): bool
    {
        if (empty($this->initialFormState)) {
            return false;
        }

        return $this->data !== $this->initialFormState;
    }
}
