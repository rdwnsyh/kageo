@php
    $record = $record ?? ($this->record ?? (method_exists($this, 'getRecord') ? $this->getRecord() : null));
    // Halaman View (read-only) tidak punya method save/create — jangan tampilkan tombol submit.
    $isViewPage = $this instanceof \Filament\Resources\Pages\ViewRecord;
    $submitMethod = isset($record) && $record?->exists ? 'save' : 'create';
    // Status yang sudah terkunci tidak bisa diubah lagi, jadi tidak perlu konfirmasi.
    $statusLocked = isset($record) && $record?->exists && $record->isStatusLocked();
@endphp

@unless($isViewPage)
<div
    class="flex flex-wrap items-center gap-3"
    x-data="{
        needsConfirm() {
            return {{ $statusLocked ? 'false' : 'true' }} && ['Disetujui', 'Ditolak'].includes($wire.data?.status)
        },
    }"
>
    <x-filament::button
        type="button"
        color="primary"
        x-on:click="needsConfirm() ? $dispatch('open-modal', { id: 'confirm-loan-final-status' }) : $wire.{{ $submitMethod }}()"
    >
        {{ $submitMethod === 'save' ? 'Update' : 'Simpan' }}
    </x-filament::button>

    <x-filament::modal
        id="confirm-loan-final-status"
        icon="heroicon-o-exclamation-triangle"
        icon-color="warning"
        alignment="center"
    >
        <x-slot name="heading">
            Simpan dengan status <span x-text="$wire.data?.status"></span>?
        </x-slot>

        <x-slot name="description">
            Status Disetujui atau Ditolak bersifat final. Setelah disimpan, status peminjaman ini tidak dapat diubah lagi.
        </x-slot>

        <x-slot name="footerActions">
            <x-filament::button
                color="gray"
                x-on:click="$dispatch('close-modal', { id: 'confirm-loan-final-status' })"
            >
                Batal
            </x-filament::button>
            <x-filament::button
                color="primary"
                x-on:click="$dispatch('close-modal', { id: 'confirm-loan-final-status' }); $wire.{{ $submitMethod }}()"
            >
                Ya, Simpan
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</div>
@endunless
