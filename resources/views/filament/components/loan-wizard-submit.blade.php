@php
    $record = $record ?? ($this->record ?? (method_exists($this, 'getRecord') ? $this->getRecord() : null));
@endphp

<div class="flex flex-wrap items-center gap-3">
    <x-filament::button
        wire:click="{{ isset($record) && $record?->exists ? 'save' : 'create' }}"
        type="button"
        color="primary"
    >
        {{ isset($record) && $record?->exists ? 'Update' : 'Simpan' }}
    </x-filament::button>
</div>
