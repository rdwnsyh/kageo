@php
    $record = $record ?? ($this->record ?? (method_exists($this, 'getRecord') ? $this->getRecord() : null));
    $user = auth()->user();
@endphp

<div class="flex flex-wrap items-center gap-3">
    @if ($user?->isRegistrar() && $record?->workflow_status === \App\Models\DataKoleksi::WORKFLOW_REGISTRAR)
        {{-- Registrar: tahap akhir, tidak diteruskan ke mana pun --}}
        <x-filament::button
            wire:click="mountAction('simpanDanTerbitkanNomor')"
            type="button"
            color="success"
        >
            Simpan &amp; Terbitkan Nomor Data
        </x-filament::button>
    @elseif ($user?->isKurator())
        {{-- Kurator --}}
        <x-filament::button
            wire:click="mountAction('simpanKeVerifikator')"
            type="button"
            color="primary"
        >
            Simpan &amp; Teruskan ke Verifikator
        </x-filament::button>
    @elseif ($user?->isVerifikator())
        {{-- Verifikator --}}
        <x-filament::button
            wire:click="mountAction('simpanKeRegistrar')"
            type="button"
            color="primary"
        >
            Simpan &amp; Teruskan ke Registrar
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
