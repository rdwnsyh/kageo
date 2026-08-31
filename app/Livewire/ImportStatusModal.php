<?php

namespace App\Livewire;

use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Imports\Models\Import;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class ImportStatusModal extends Component
{
    public string $activeTab = 'import';

    // State untuk Modal Konfirmasi Hapus
    public bool $showDeleteModal = false;
    public ?int $deletingId = null;
    public string $deletingType = 'import';
    public string $deletingFileName = '';

    // State untuk Modal Konfirmasi Batal
    public bool $showCancelModal = false;
    public ?int $cancelingId = null;
    public string $cancelingType = 'import';
    public string $cancelingFileName = '';

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['import', 'export'])) {
            $this->activeTab = $tab;
        }
    }

    public function promptDelete(int $id, string $type, string $fileName): void
    {
        $this->deletingId = $id;
        $this->deletingType = $type;
        $this->deletingFileName = $fileName;
        $this->showDeleteModal = true;
    }

    public function confirmDelete(): void
    {
        if (! $this->deletingId) {
            $this->closeModals();
            return;
        }

        if ($this->deletingType === 'import') {
            $import = Import::find($this->deletingId);
            if ($import) {
                $import->failedRows()->delete();
                if (! empty($import->file_path) && Storage::exists($import->file_path)) {
                    Storage::delete($import->file_path);
                }
                $import->delete();
            }
            Notification::make()
                ->title('Riwayat Impor Dihapus')
                ->body("Riwayat impor berkas {$this->deletingFileName} berhasil dihapus.")
                ->success()
                ->send();
        } else {
            $export = Export::find($this->deletingId);
            if ($export) {
                try {
                    $directory = $export->getFileDirectory();
                    if ($export->getFileDisk()->exists($directory)) {
                        $export->getFileDisk()->deleteDirectory($directory);
                    }
                } catch (\Throwable $e) {
                    // Ignore
                }
                $export->delete();
            }
            Notification::make()
                ->title('Riwayat Ekspor Dihapus')
                ->body("Riwayat ekspor berkas {$this->deletingFileName} berhasil dihapus.")
                ->success()
                ->send();
        }

        $this->closeModals();
    }

    public function promptCancel(int $id, string $type, string $fileName): void
    {
        $this->cancelingId = $id;
        $this->cancelingType = $type;
        $this->cancelingFileName = $fileName;
        $this->showCancelModal = true;
    }

    public function confirmCancel(): void
    {
        if (! $this->cancelingId) {
            $this->closeModals();
            return;
        }

        if ($this->cancelingType === 'import') {
            $import = Import::find($this->cancelingId);
            if ($import) {
                $import->update([
                    'completed_at' => now(),
                    'total_rows' => max($import->processed_rows, 1),
                ]);
            }
            Notification::make()
                ->title('Proses Impor Dibatalkan')
                ->body("Proses impor berkas {$this->cancelingFileName} telah dibatalkan.")
                ->warning()
                ->send();
        } else {
            $export = Export::find($this->cancelingId);
            if ($export) {
                $export->update([
                    'completed_at' => now(),
                    'total_rows' => max($export->processed_rows, 1),
                ]);
            }
            Notification::make()
                ->title('Proses Ekspor Dibatalkan')
                ->body("Proses ekspor berkas {$this->cancelingFileName} telah dibatalkan.")
                ->warning()
                ->send();
        }

        $this->closeModals();
    }

    public function closeModals(): void
    {
        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->deletingFileName = '';

        $this->showCancelModal = false;
        $this->cancelingId = null;
        $this->cancelingFileName = '';
    }

    public function render()
    {
        $imports = Import::query()
            ->latest()
            ->take(15)
            ->get();

        $exports = Export::query()
            ->latest()
            ->take(15)
            ->get();

        return view('livewire.import-status-modal', [
            'imports' => $imports,
            'exports' => $exports,
        ]);
    }
}
