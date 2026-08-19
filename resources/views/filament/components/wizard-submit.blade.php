<div class="flex flex-wrap items-center gap-3">
    @if (isset($record) && $record?->exists && auth()->user()?->isKurator())
        {{-- Kurator di Edit: pakai header action yang sudah terdaftar & punya modal catatan --}}
        <x-filament::button
            wire:click="mountAction('teruskan_ke_verifikator')"
            type="button"
            color="primary"
        >
            Simpan &amp; Teruskan ke Verifikator
        </x-filament::button>
    @elseif (isset($record) && $record?->exists && auth()->user()?->isVerifikator())
        {{-- Verifikator di Edit: pakai header action yang sudah terdaftar & punya modal catatan --}}
        <x-filament::button
            wire:click="mountAction('teruskan_ke_registrar')"
            type="button"
            color="primary"
        >
            Simpan &amp; Teruskan ke Registrar
        </x-filament::button>
    @else
        {{-- Data Entry di Create / Edit Draft --}}
        <x-filament::button
            wire:click="saveWithStatus('kurator')"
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
