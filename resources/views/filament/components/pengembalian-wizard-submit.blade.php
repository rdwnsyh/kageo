@php
    $record = $record ?? ($this->record ?? (method_exists($this, 'getRecord') ? $this->getRecord() : null));
@endphp

<div class="flex flex-wrap items-center gap-3">
    <x-filament::button
        wire:click="create"
        wire:loading.attr="disabled"
        type="button"
        color="primary"
    >
        Simpan
    </x-filament::button>
</div>
