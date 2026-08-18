@php
    use App\Models\DataKoleksi;

    /** @var \App\Models\DataKoleksi $record */
    $steps    = $timeline['steps'];
    $events   = $timeline['events'];
    $current  = $timeline['current'];
    $progress = $timeline['progress'];

    // Kelas ditulis utuh (bukan dirangkai) agar terdeteksi Tailwind saat build.
    $stepStyles = [
        'done' => [
            'node'  => 'bg-emerald-500 text-white ring-4 ring-emerald-100',
            'title' => 'text-gray-900',
            'line'  => 'bg-emerald-500',
            'chip'  => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
            'chipLabel' => 'Selesai',
        ],
        'current' => [
            'node'  => 'bg-indigo-600 text-white ring-4 ring-indigo-100',
            'title' => 'text-gray-900 font-semibold',
            'line'  => 'bg-gray-200',
            'chip'  => 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200',
            'chipLabel' => 'Sedang berjalan',
        ],
        'revisit' => [
            'node'  => 'bg-amber-500 text-white ring-4 ring-amber-100',
            'title' => 'text-gray-900',
            'line'  => 'bg-gray-200',
            'chip'  => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
            'chipLabel' => 'Pernah dilalui',
        ],
        'pending' => [
            'node'  => 'bg-gray-100 text-gray-400 ring-4 ring-gray-50',
            'title' => 'text-gray-400',
            'line'  => 'bg-gray-200',
            'chip'  => 'bg-gray-50 text-gray-500 ring-1 ring-gray-200',
            'chipLabel' => 'Belum dikerjakan',
        ],
    ];

    $eventStyles = [
        'gray'    => 'bg-gray-100 text-gray-600',
        'warning' => 'bg-orange-100 text-orange-600',
        'info'    => 'bg-blue-100 text-blue-600',
        'primary' => 'bg-indigo-100 text-indigo-600',
        'success' => 'bg-emerald-100 text-emerald-600',
        'danger'  => 'bg-red-100 text-red-600',
    ];

    $badgeStyles = [
        'gray'    => 'bg-gray-100 text-gray-700 ring-gray-200',
        'warning' => 'bg-orange-100 text-orange-700 ring-orange-200',
        'info'    => 'bg-blue-100 text-blue-700 ring-blue-200',
        'primary' => 'bg-indigo-100 text-indigo-700 ring-indigo-200',
        'success' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
        'danger'  => 'bg-red-100 text-red-700 ring-red-200',
    ];

    // Tanggal selalu ditampilkan dalam bahasa Indonesia, mis. "11 Agustus 2026, 21:09".
    $fmt = fn ($date, string $kosong = '-') => $date
        ? $date->locale('id')->translatedFormat('d F Y, H:i')
        : $kosong;
@endphp

<div x-data="{ tab: 'timeline' }" class="space-y-4 text-sm">
    {{-- Ringkasan koleksi --}}
    <div class="rounded-xl bg-gray-50 p-4 ring-1 ring-gray-200">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="truncate font-semibold text-gray-900">
                    {{ $record->nama_koleksi ?: 'Tanpa nama koleksi' }}
                </p>
                <p class="mt-0.5 text-xs text-gray-500">
                    {{ $record->no_registrasi ? 'No. Registrasi: ' . $record->no_registrasi : 'Nomor registrasi belum terbit' }}
                    @if ($record->no_inventaris)
                        &middot; No. Inventaris: {{ $record->no_inventaris }}
                    @endif
                </p>
            </div>

            <span @class([
                'shrink-0 rounded-full px-3 py-1 text-xs font-medium ring-1',
                $badgeStyles[$current['color']] ?? $badgeStyles['gray'],
            ])>
                {{ $current['label'] }}
            </span>
        </div>

        <dl class="mt-3 grid grid-cols-1 gap-x-4 gap-y-1 text-xs text-gray-600 sm:grid-cols-2">
            <div class="flex gap-1">
                <dt class="text-gray-500">Tanggal dibuat:</dt>
                <dd class="font-medium">{{ $fmt($record->created_at) }}</dd>
            </div>
            <div class="flex gap-1">
                <dt class="text-gray-500">Pembaruan terakhir:</dt>
                <dd class="font-medium">{{ $fmt($record->updated_at) }}</dd>
            </div>
        </dl>

        <div class="mt-3">
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-200">
                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $progress }}%"></div>
            </div>
            <p class="mt-1 text-xs text-gray-500">Progres alur kerja: {{ $progress }}%</p>
        </div>
    </div>

    {{-- Navigasi tab: Timeline vs Riwayat --}}
    <x-filament::tabs contained label="Timeline & Riwayat">
        <x-filament::tabs.item
            icon="heroicon-m-flag"
            alpine-active="tab === 'timeline'"
            x-on:click="tab = 'timeline'"
        >
            Timeline
        </x-filament::tabs.item>

        <x-filament::tabs.item
            icon="heroicon-m-list-bullet"
            :badge="$events->count() ?: null"
            alpine-active="tab === 'riwayat'"
            x-on:click="tab = 'riwayat'"
        >
            Riwayat
        </x-filament::tabs.item>
    </x-filament::tabs>

    {{-- Tab 1: kerangka tahapan --}}
    <div x-show="tab === 'timeline'">
        <ol class="relative">
            @foreach ($steps as $index => $step)
                @php $style = $stepStyles[$step['state']] ?? $stepStyles['pending']; @endphp

                <li class="relative flex gap-3 pb-5 last:pb-0">
                    {{-- Garis penghubung --}}
                    @unless ($loop->last)
                        <span @class(['absolute left-[15px] top-9 h-[calc(100%-1.75rem)] w-0.5', $style['line']])></span>
                    @endunless

                    <span @class(['relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full', $style['node']])>
                        <x-filament::icon :icon="$step['icon']" class="h-4 w-4" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span @class(['text-sm', $style['title']])>
                                {{ $index + 1 }}. {{ $step['label'] }}
                            </span>
                            <span @class(['rounded-full px-2 py-0.5 text-[11px] font-medium', $style['chip']])>
                                {{ $style['chipLabel'] }}
                            </span>
                        </div>

                        <p class="mt-0.5 text-xs text-gray-500">{{ $step['role'] }}</p>

                        @unless ($step['is_last'])
                            <p class="mt-1 text-xs text-gray-600">
                                <span class="text-gray-500">Masuk antrian:</span>
                                {{ $fmt($step['at'], $step['state'] === 'pending' ? 'belum ada tanggal' : 'tidak tercatat') }}
                            </p>
                        @endunless

                        <p class="mt-0.5 text-xs text-gray-600">
                            <span class="text-gray-500">{{ $step['is_last'] ? 'Tanggal selesai:' : 'Diproses:' }}</span>
                            {{ $fmt($step['done_at'], match ($step['state']) {
                                'current' => 'masih dalam proses',
                                'pending' => 'belum ada tanggal',
                                default   => 'tidak tercatat',
                            }) }}
                            @if ($step['done_by'])
                                &middot; oleh {{ $step['done_by'] }}
                            @endif
                        </p>

                        @if ($step['note'])
                            <p class="mt-1 rounded-lg bg-red-50 px-2 py-1 text-xs text-red-700 ring-1 ring-red-100">
                                Alasan pengembalian: {{ $step['note'] }}
                            </p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>

    {{-- Tab 2: riwayat kronologis --}}
    {{-- display:none awal agar tidak berkedip sebelum Alpine aktif (tema tidak memuat CSS x-cloak) --}}
    <div x-show="tab === 'riwayat'" style="display: none">
        <p class="mb-3 text-xs text-gray-500">Urut dari kejadian terbaru.</p>

        @if ($events->isEmpty())
            <p class="rounded-lg bg-gray-50 px-3 py-4 text-center text-xs text-gray-500 ring-1 ring-gray-200">
                Belum ada riwayat perpindahan status untuk data ini.
            </p>
        @else
            <ul class="space-y-3">
                @foreach ($events as $event)
                    <li class="flex gap-3">
                        <span @class([
                            'flex h-7 w-7 shrink-0 items-center justify-center rounded-full',
                            $eventStyles[$event->color] ?? $eventStyles['gray'],
                        ])>
                            <x-filament::icon :icon="$event->icon" class="h-4 w-4" />
                        </span>

                        <div class="min-w-0 flex-1 border-b border-gray-100 pb-3 last:border-0 last:pb-0">
                            <p class="text-sm text-gray-900">{{ $event->title }}</p>
                            <p class="mt-0.5 text-xs text-gray-500">
                                <span class="font-medium text-gray-600">{{ $fmt($event->created_at) }}</span>
                                @if ($event->actor)
                                    &middot; oleh {{ $event->actor }}
                                @endif
                            </p>

                            @if ($event->catatan)
                                <p class="mt-1 rounded-lg bg-red-50 px-2 py-1 text-xs text-red-700 ring-1 ring-red-100">
                                    Alasan pengembalian: {{ $event->catatan }}
                                </p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
