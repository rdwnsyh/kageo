<div class="flex flex-wrap items-center gap-3">
    <x-filament::button
        wire:click="saveWithStatus('kurator')"
        type="button"
        color="primary"
    >
        {{ isset($record) && $record?->exists ? 'Update & Teruskan ke Kurator' : 'Simpan & Teruskan ke Kurator' }}
    </x-filament::button>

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
