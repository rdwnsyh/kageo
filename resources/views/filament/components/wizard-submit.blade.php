@php
    $record = $record ?? ($this->record ?? (method_exists($this, 'getRecord') ? $this->getRecord() : null));
    $user = auth()->user();
    $status = $record?->workflow_status;
    $isAdmin = (bool) ($user?->isSuperAdmin() || $user?->hasAnyRole(['Administrator', 'super_admin']));
@endphp

<div class="flex flex-wrap items-center gap-3">
    @if (($user?->isRegistrar() || $isAdmin) && $status === \App\Models\DataKoleksi::WORKFLOW_REGISTRAR)
        {{-- Registrar: tahap akhir, terbitkan nomor --}}
        <x-filament::button
            wire:click="mountAction('simpanDanTerbitkanNomor')"
            type="button"
            color="success"
        >
            Simpan &amp; Terbitkan Nomor Data
        </x-filament::button>
    @elseif (($user?->isVerifikator() || $isAdmin) && in_array($status, [\App\Models\DataKoleksi::WORKFLOW_VERIFIKATOR, \App\Models\DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR]))
        {{-- Verifikator: teruskan ke Registrar --}}
        <x-filament::button
            wire:click="mountAction('simpanKeRegistrar')"
            type="button"
            color="primary"
        >
            Simpan &amp; Teruskan ke Registrar
        </x-filament::button>
    @elseif (($user?->isKurator() || $isAdmin) && in_array($status, [\App\Models\DataKoleksi::WORKFLOW_KURATOR, \App\Models\DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR]))
        {{-- Kurator: teruskan ke Verifikator --}}
        <x-filament::button
            wire:click="mountAction('simpanKeVerifikator')"
            type="button"
            color="primary"
        >
            Simpan &amp; Teruskan ke Verifikator
        </x-filament::button>
    @elseif ($status === \App\Models\DataKoleksi::WORKFLOW_SELESAI)
        {{-- Selesai: simpan perubahan bila diedit --}}
        <x-filament::button
            wire:click="save"
            type="button"
            color="primary"
        >
            Simpan Perubahan
        </x-filament::button>
    @else
        {{-- Data Entry Create / Edit draft --}}
        <x-filament::button
            wire:click="mountAction('simpanKeKurator')"
            type="button"
            color="primary"
        >
            {{ isset($record) && $record?->exists ? 'Update & Teruskan ke Kurator' : 'Simpan & Teruskan ke Kurator' }}
        </x-filament::button>
    @endif
</div>
