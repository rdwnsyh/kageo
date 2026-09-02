@php
    $record = $record ?? ($this->record ?? (method_exists($this, 'getRecord') ? $this->getRecord() : null));
    $user = auth()->user();
@endphp

<div class="flex flex-wrap items-center gap-3">
    @if ($user?->isKurator())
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

    <x-filament::button
        tag="a"
        :href="\App\Filament\Resources\DataKoleksiResource::getUrl('index')"
        color="gray"
    >
        Batal
    </x-filament::button>

    <x-filament::button
        wire:click="saveWithStatus('draft')"
        type="button"
        color="gray"
    >
        {{ isset($record) && $record?->exists ? 'Update Draft' : 'Draft' }}
    </x-filament::button>
</div>
