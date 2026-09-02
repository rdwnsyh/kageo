<?php

namespace App\Filament\Resources\DataKoleksiResource\Pages;

use App\Filament\Resources\DataKoleksiResource;
use App\Models\DataKoleksi;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Facades\FilamentView;

class CreateDataKoleksi extends CreateRecord
{
    protected static string $resource = DataKoleksiResource::class;

    public ?string $tempNewNoRegistrasi = null;
    public ?string $tempOldNoRegistrasi = null;
    public ?string $tempNewNoInventaris = null;
    public ?string $tempOldNoInventaris = null;
    public ?bool $tempCreateAnother = null;
    public bool $tempIsSubmitting = false;

    public ?string $targetWorkflowStatus = null;
    public bool $isSavingDraft = false;

    protected function getHeaderActions(): array
    {
        return [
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
            ->modalDescription('Data akan disimpan dan diteruskan ke antrian Kurator.')
            ->modalSubmitActionLabel('Simpan & Teruskan')
            ->modalCancelActionLabel('Batal')
            ->form([
                \Filament\Forms\Components\Textarea::make('catatan')
                    ->label('Catatan untuk Kurator (opsional)')
                    ->helperText('Boleh dikosongkan. Bila diisi, catatan tampil saat Kurator membuka data ini.')
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->action(function (array $data) {
                $this->data['catatan_workflow'] = $data['catatan'] ?? null;
                $this->targetWorkflowStatus = DataKoleksi::WORKFLOW_KURATOR;
                $this->isSavingDraft = false;
                $this->create();
            });
    }

    public function simpanKeVerifikatorAction(): Actions\Action
    {
        return Actions\Action::make('simpanKeVerifikator')
            ->modalHeading('Simpan & Teruskan ke Verifikator?')
            ->modalDescription('Data akan disimpan dan diteruskan ke antrian Verifikator.')
            ->modalSubmitActionLabel('Simpan & Teruskan')
            ->modalCancelActionLabel('Batal')
            ->form([
                \Filament\Forms\Components\Textarea::make('catatan')
                    ->label('Catatan untuk Verifikator (opsional)')
                    ->helperText('Boleh dikosongkan. Bila diisi, catatan tampil saat Verifikator membuka data ini.')
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->action(function (array $data) {
                $this->data['catatan_workflow'] = $data['catatan'] ?? null;
                $this->targetWorkflowStatus = DataKoleksi::WORKFLOW_VERIFIKATOR;
                $this->isSavingDraft = false;
                $this->create();
            });
    }

    public function simpanKeRegistrarAction(): Actions\Action
    {
        return Actions\Action::make('simpanKeRegistrar')
            ->modalHeading('Simpan & Teruskan ke Registrar?')
            ->modalDescription('Data akan disimpan dan diteruskan ke antrian Penetapan & Registrasi.')
            ->modalSubmitActionLabel('Simpan & Teruskan')
            ->modalCancelActionLabel('Batal')
            ->form([
                \Filament\Forms\Components\Textarea::make('catatan')
                    ->label('Catatan untuk Registrar (opsional)')
                    ->helperText('Boleh dikosongkan. Bila diisi, catatan tampil saat Registrar membuka data ini.')
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->action(function (array $data) {
                $this->data['catatan_workflow'] = $data['catatan'] ?? null;
                $this->targetWorkflowStatus = DataKoleksi::WORKFLOW_REGISTRAR;
                $this->isSavingDraft = false;
                $this->create();
            });
    }

    public function saveWithStatus(string $status): void
    {
        $this->targetWorkflowStatus = $status === 'kurator'
            ? DataKoleksi::WORKFLOW_KURATOR
            : DataKoleksi::WORKFLOW_DRAFT;

        $this->isSavingDraft = ($this->targetWorkflowStatus === DataKoleksi::WORKFLOW_DRAFT);

        $this->create();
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
                    if ($rule instanceof \Illuminate\Validation\Rules\RequiredIf) {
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

    protected function getCreatedNotificationTitle(): ?string
    {
        return match ($this->targetWorkflowStatus) {
            DataKoleksi::WORKFLOW_KURATOR => 'Data berhasil disimpan dan diteruskan ke Kurator',
            DataKoleksi::WORKFLOW_VERIFIKATOR => 'Data berhasil disimpan dan diteruskan ke Verifikator',
            DataKoleksi::WORKFLOW_REGISTRAR => 'Data berhasil disimpan dan diteruskan ke Registrar',
            default => 'Data berhasil disimpan sebagai Draft',
        };
    }

    protected function mutateFormDataBeforeCreate(array $data): array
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

        $data['workflow_status'] = $this->targetWorkflowStatus ?? DataKoleksi::WORKFLOW_DRAFT;

        // No. registrasi & inventaris diterbitkan saat Registrar approve, bukan saat data entry.
        // Super Admin / Administrator tetap bisa set manual.
        if (! auth()->user()?->isSuperAdmin() && ! auth()->user()?->hasRole('Administrator')) {
            $data['no_registrasi'] = null;
            $data['no_inventaris'] = null;
        }

        return $data;
    }


    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    /**
     * Catatan opsional dari wizard ikut tersimpan ke riwayat workflow
     * data yang baru dibuat, supaya Kurator bisa membacanya.
     */
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $record = new (static::getModel())();

        $record->workflowCatatan = filled($this->data['catatan_workflow'] ?? null)
            ? trim($this->data['catatan_workflow'])
            : null;

        $record->fill($data);
        $record->save();

        return $record;
    }

    public function create(bool $another = false): void
    {
        $this->tempIsSubmitting = true;
        $this->saveRecordWithDuplicateCheck($another);
    }

    public function saveRecordWithDuplicateCheck(bool $another = false): void
    {
        $this->authorizeAccess();

        $this->isCreating = true;

        try {
            $this->callHook('beforeValidate');

            $data = $this->form->getState();

            $this->callHook('afterValidate');

            $data = $this->mutateFormDataBeforeCreate($data);
        } catch (\Throwable $exception) {
            $this->isCreating = false;

            throw $exception;
        }

        $data['workflow_status'] = $this->targetWorkflowStatus ?? DataKoleksi::WORKFLOW_DRAFT;

        // No. registrasi hanya di-generate saat create untuk Super Admin / Administrator
        $noRegistrasi = $data['no_registrasi'] ?? null;
        if (! auth()->user()?->isSuperAdmin() && ! auth()->user()?->hasRole('Administrator')) {
            $data['no_registrasi'] = null;
            $data['no_inventaris'] = null;
            $noRegistrasi = null;
        } else {
            if (empty($noRegistrasi)) {
                $noRegistrasi = DataKoleksi::generateNextNoRegistrasi();
                $data['no_registrasi'] = $noRegistrasi;
                $this->data['no_registrasi'] = $noRegistrasi;
            }
        }

        $noInventaris = $data['no_inventaris'] ?? null;
        $kodeKoleksi = $data['kode_koleksi'] ?? null;

        $regDuplicate = $noRegistrasi && DataKoleksi::where('no_registrasi', $noRegistrasi)->exists();
        $invDuplicate = $noInventaris && DataKoleksi::where('no_inventaris', $noInventaris)->exists();

        if ($regDuplicate || $invDuplicate) {
            if ($regDuplicate) {
                $this->tempNewNoRegistrasi = DataKoleksi::generateNextNoRegistrasi();
                $this->tempOldNoRegistrasi = $noRegistrasi;
            } else {
                $this->tempNewNoRegistrasi = null;
                $this->tempOldNoRegistrasi = null;
            }

            if ($invDuplicate) {
                $this->tempNewNoInventaris = DataKoleksi::generateNextNoInventaris($kodeKoleksi);
                $this->tempOldNoInventaris = $noInventaris;
            } else {
                $this->tempNewNoInventaris = null;
                $this->tempOldNoInventaris = null;
            }

            $this->tempCreateAnother = $another;
            $this->tempIsSubmitting = true;
            $this->isCreating = false;

            // Trigger modal Action
            $this->mountAction('confirmNoRegistrasiChanged');
            return;
        }

        try {
            $this->beginDatabaseTransaction();

            $this->callHook('beforeCreate');

            $this->record = $this->handleRecordCreation($data);

            $this->form->model($this->getRecord())->saveRelationships();

            $this->callHook('afterCreate');
        } catch (Halt $exception) {
            $exception->shouldRollbackDatabaseTransaction() ?
                $this->rollBackDatabaseTransaction() :
                $this->commitDatabaseTransaction();

            $this->isCreating = false;

            return;
        } catch (\Throwable $exception) {
            $this->rollBackDatabaseTransaction();

            $this->isCreating = false;

            throw $exception;
        }

        $this->commitDatabaseTransaction();

        $this->rememberData();

        $this->getCreatedNotification()?->send();

        if ($another) {
            $this->form->model($this->getRecord()::class);
            $this->record = null;

            $this->fillForm();

            $this->isCreating = false;

            return;
        }

        $redirectUrl = $this->getRedirectUrl();

        $this->redirect($redirectUrl, navigate: FilamentView::hasSpaMode($redirectUrl));
    }

    public function confirmNoRegistrasiChangedAction(): Actions\Action
    {
        return Actions\Action::make('confirmNoRegistrasiChanged')
            ->modalHeading('Nomor Registrasi / Inventaris Duplikat')
            ->modalDescription(fn() => $this->getDuplicateModalDescription())
            ->action(function () {
                if ($this->tempNewNoRegistrasi) {
                    $this->data['no_registrasi'] = $this->tempNewNoRegistrasi;
                }
                if ($this->tempNewNoInventaris) {
                    $this->data['no_inventaris'] = $this->tempNewNoInventaris;
                }

                if ($this->tempIsSubmitting) {
                    $this->saveRecordWithDuplicateCheck($this->tempCreateAnother ?? false);
                } else {
                    $msgParts = [];
                    if ($this->tempNewNoRegistrasi) {
                        $msgParts[] = "nomor registrasi menjadi {$this->tempNewNoRegistrasi}";
                    }
                    if ($this->tempNewNoInventaris) {
                        $msgParts[] = "nomor inventaris menjadi {$this->tempNewNoInventaris}";
                    }
                    $msg = "Telah diperbarui: " . implode(" dan ", $msgParts) . ". Silakan klik 'Selanjutnya' untuk melanjutkan.";

                    \Filament\Notifications\Notification::make()
                        ->success()
                        ->title('Data Diperbarui')
                        ->body($msg)
                        ->send();
                }
            })
            ->modalSubmitActionLabel('Simpan dan Lanjutkan')
            ->modalCancelActionLabel('Batal');
    }

    protected function getDuplicateModalDescription(): string
    {
        if ($this->tempNewNoRegistrasi && $this->tempNewNoInventaris) {
            return "Nomor registrasi {$this->tempOldNoRegistrasi} dan nomor inventaris {$this->tempOldNoInventaris} sudah digunakan oleh data lain. Sistem telah men-generate nomor baru:\n- Nomor Registrasi: {$this->tempNewNoRegistrasi}\n- Nomor Inventaris: {$this->tempNewNoInventaris}\n\nApakah Anda setuju menggunakan nomor baru ini untuk melanjutkan?";
        } elseif ($this->tempNewNoRegistrasi) {
            return "Nomor registrasi {$this->tempOldNoRegistrasi} sudah digunakan oleh data lain. Sistem telah men-generate nomor registrasi baru yaitu {$this->tempNewNoRegistrasi}. Apakah Anda setuju menggunakan nomor registrasi baru ini untuk melanjutkan?";
        } else {
            return "Nomor inventaris {$this->tempOldNoInventaris} sudah digunakan oleh data lain. Sistem telah men-generate nomor inventaris baru yaitu {$this->tempNewNoInventaris}. Apakah Anda setuju menggunakan nomor inventaris baru ini untuk melanjutkan?";
        }
    }
}
