@php
    $record = $getRecord();
    $state = $getState();
    $recordKey = $this->getTableRecordKey($record);
    $canEdit = \App\Filament\Resources\PenetapanNupBmnResource::canEdit($record);
@endphp

<div
    wire:key="nup-bmn-{{ $recordKey }}-{{ md5((string) $state) }}"
    x-data="{
        editing: false,
        saving: false,
        value: @js($state),
        original: @js($state),
        edit() {
            this.value = this.original
            this.editing = true
            this.$nextTick(() => this.$refs.input.focus())
        },
        cancel() {
            this.value = this.original
            this.editing = false
        },
        async save() {
            if (this.saving) return
            this.saving = true
            const ok = await $wire.simpanNupBmn(@js($recordKey), this.value)
            this.saving = false
            if (ok) this.editing = false
        },
    }"
    x-on:click.stop
    class="px-3 py-4"
    style="min-width: 15rem"
>
    <div x-show="! editing" class="flex items-center gap-2">
        @if (filled($state))
            <span class="text-sm text-gray-950 dark:text-white">{{ $state }}</span>
        @else
            <span class="text-sm text-gray-400 dark:text-gray-500">Belum ditetapkan</span>
        @endif

        @if ($canEdit)
            <x-filament::icon-button
                icon="heroicon-m-pencil-square"
                size="sm"
                color="primary"
                label="Edit NUP"
                tooltip="Edit NUP"
                {{-- tampil saat baris di-hover (tr diberi class group lewat recordClasses) --}}
                class="opacity-0 transition group-hover:opacity-100 focus-visible:opacity-100"
                x-on:click="edit()"
            />
        @endif
    </div>

    @if ($canEdit)
        <div x-show="editing" x-cloak class="flex items-center gap-2">
            <x-filament::input.wrapper class="flex-1">
                <x-filament::input
                    type="text"
                    maxlength="50"
                    placeholder="Isi NUP di sini..."
                    x-ref="input"
                    x-model="value"
                    x-bind:disabled="saving"
                    x-on:keydown.enter.prevent="save()"
                    x-on:keydown.escape.prevent="cancel()"
                />
            </x-filament::input.wrapper>

            <div class="flex flex-col gap-1">
                <x-filament::icon-button
                    icon="heroicon-m-check"
                    size="sm"
                    color="success"
                    label="Simpan"
                    tooltip="Simpan (Enter)"
                    x-on:click="save()"
                    x-bind:disabled="saving"
                />

                <x-filament::icon-button
                    icon="heroicon-m-x-mark"
                    size="sm"
                    color="gray"
                    label="Batal"
                    tooltip="Batal (Esc)"
                    x-on:click="cancel()"
                    x-bind:disabled="saving"
                />
            </div>
        </div>
    @endif
</div>
