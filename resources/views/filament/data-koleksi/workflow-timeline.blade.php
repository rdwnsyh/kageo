@php
    use App\Models\DataKoleksi;

    /** @var \App\Models\DataKoleksi $record */
    $steps    = $timeline['steps'];
    $events   = $timeline['events'];
    $current  = $timeline['current'];
    $progress = $timeline['progress'];

    // Kelas ditulis utuh (bukan dirangkai) agar terdeteksi Tailwind saat build.
    // Ditambahkan nodeStyle & chipStyle sebagai inline fallback bila aset CSS server belum direbuild.
    $stepStyles = [
        'done' => [
            'node'      => 'bg-emerald-500 text-white ring-4 ring-emerald-100 dark:ring-emerald-950/50',
            'nodeStyle' => 'background-color: #10b981; color: #ffffff; box-shadow: 0 0 0 4px #d1fae5;',
            'title'     => 'text-gray-900 dark:text-gray-100 font-medium',
            'line'      => 'bg-emerald-500',
            'lineStyle' => 'background-color: #10b981;',
            'chip'      => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-400 dark:ring-emerald-800',
            'chipStyle' => 'background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;',
            'chipLabel' => 'Selesai',
        ],
        'current' => [
            'node'      => 'bg-indigo-600 text-white ring-4 ring-indigo-100 dark:ring-indigo-950/50',
            'nodeStyle' => 'background-color: #4f46e5; color: #ffffff; box-shadow: 0 0 0 4px #e0e7ff;',
            'title'     => 'text-gray-900 dark:text-gray-100 font-semibold',
            'line'      => 'bg-gray-200 dark:bg-gray-700',
            'lineStyle' => 'background-color: #e5e7eb;',
            'chip'      => 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200 dark:bg-indigo-950/50 dark:text-indigo-400 dark:ring-indigo-800',
            'chipStyle' => 'background-color: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe;',
            'chipLabel' => 'Sedang berjalan',
        ],
        'revisit' => [
            'node'      => 'bg-amber-500 text-white ring-4 ring-amber-100 dark:ring-amber-950/50',
            'nodeStyle' => 'background-color: #f59e0b; color: #ffffff; box-shadow: 0 0 0 4px #fef3c7;',
            'title'     => 'text-gray-900 dark:text-gray-100 font-medium',
            'line'      => 'bg-gray-200 dark:bg-gray-700',
            'lineStyle' => 'background-color: #e5e7eb;',
            'chip'      => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200 dark:bg-amber-950/50 dark:text-amber-400 dark:ring-amber-800',
            'chipStyle' => 'background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a;',
            'chipLabel' => 'Pernah dilalui',
        ],
        'pending' => [
            'node'      => 'bg-gray-100 text-gray-400 ring-4 ring-gray-50 dark:bg-gray-800 dark:text-gray-500 dark:ring-gray-900',
            'nodeStyle' => 'background-color: #f3f4f6; color: #9ca3af; box-shadow: 0 0 0 4px #f9fafb;',
            'title'     => 'text-gray-400 dark:text-gray-500',
            'line'      => 'bg-gray-200 dark:bg-gray-700',
            'lineStyle' => 'background-color: #e5e7eb;',
            'chip'      => 'bg-gray-50 text-gray-500 ring-1 ring-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:ring-gray-700',
            'chipStyle' => 'background-color: #f9fafb; color: #6b7280; border: 1px solid #e5e7eb;',
            'chipLabel' => 'Belum dikerjakan',
        ],
    ];

    $eventStyles = [
        'gray'    => ['class' => 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400', 'style' => 'background-color: #f3f4f6; color: #4b5563;'],
        'warning' => ['class' => 'bg-orange-100 text-orange-600 dark:bg-orange-950/50 dark:text-orange-400', 'style' => 'background-color: #ffedd5; color: #ea580c;'],
        'info'    => ['class' => 'bg-blue-100 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400', 'style' => 'background-color: #dbeafe; color: #2563eb;'],
        'primary' => ['class' => 'bg-indigo-100 text-indigo-600 dark:bg-indigo-950/50 dark:text-indigo-400', 'style' => 'background-color: #e0e7ff; color: #4f46e5;'],
        'success' => ['class' => 'bg-emerald-100 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400', 'style' => 'background-color: #d1fae5; color: #059669;'],
        'danger'  => ['class' => 'bg-red-100 text-red-600 dark:bg-red-950/50 dark:text-red-400', 'style' => 'background-color: #fee2e2; color: #dc2626;'],
    ];

    $badgeStyles = [
        'gray'    => ['class' => 'bg-gray-100 text-gray-700 ring-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700', 'style' => 'background-color: #f3f4f6; color: #374151; border: 1px solid #e5e7eb;'],
        'warning' => ['class' => 'bg-orange-100 text-orange-700 ring-orange-200 dark:bg-orange-950/50 dark:text-orange-400 dark:ring-orange-800', 'style' => 'background-color: #ffedd5; color: #c2410c; border: 1px solid #fed7aa;'],
        'info'    => ['class' => 'bg-blue-100 text-blue-700 ring-blue-200 dark:bg-blue-950/50 dark:text-blue-400 dark:ring-blue-800', 'style' => 'background-color: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe;'],
        'primary' => ['class' => 'bg-indigo-100 text-indigo-700 ring-indigo-200 dark:bg-indigo-950/50 dark:text-indigo-400 dark:ring-primary-800', 'style' => 'background-color: #e0e7ff; color: #4338ca; border: 1px solid #c7d2fe;'],
        'success' => ['class' => 'bg-emerald-100 text-emerald-700 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-400 dark:ring-emerald-800', 'style' => 'background-color: #d1fae5; color: #047857; border: 1px solid #a7f3d0;'],
        'danger'  => ['class' => 'bg-red-100 text-red-700 ring-red-200 dark:bg-red-950/50 dark:text-red-400 dark:ring-red-800', 'style' => 'background-color: #fee2e2; color: #b91c1c; border: 1px solid #fecaca;'],
    ];

    // Tanggal selalu ditampilkan dalam bahasa Indonesia, mis. "11 Agustus 2026, 21:09".
    $fmt = fn ($date, string $kosong = '-') => $date
        ? $date->locale('id')->translatedFormat('d F Y, H:i')
        : $kosong;

    $badge = $badgeStyles[$current['color']] ?? $badgeStyles['gray'];

    // Kotak catatan: biru untuk catatan penerusan, merah untuk alasan pengembalian.
    $noteBox = [
        'note' => [
            'class' => 'mt-1 rounded-lg bg-blue-50 px-2 py-1 text-xs text-blue-800 ring-1 ring-blue-100 dark:bg-blue-950/50 dark:text-blue-300 dark:ring-blue-900',
            'style' => 'background-color: #eff6ff; color: #1e40af; border: 1px solid #dbeafe;',
        ],
        'return' => [
            'class' => 'mt-1 rounded-lg bg-red-50 px-2 py-1 text-xs text-red-700 ring-1 ring-red-100 dark:bg-red-950/50 dark:text-red-400 dark:ring-red-900',
            'style' => 'background-color: #fef2f2; color: #b91c1c; border: 1px solid #fee2e2;',
        ],
    ];
@endphp

<div x-data="{ tab: 'timeline' }" class="space-y-4 text-sm">
    {{-- Ringkasan koleksi --}}
    <div class="rounded-xl bg-gray-50 p-4 ring-1 ring-gray-200 dark:bg-gray-800/60 dark:ring-gray-700">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="truncate font-semibold text-gray-900 dark:text-gray-100">
                    {{ $record->nama_koleksi ?: 'Tanpa nama koleksi' }}
                </p>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    {{ $record->no_registrasi ? 'No. Registrasi: ' . $record->no_registrasi : 'Nomor registrasi belum terbit' }}
                    @if ($record->no_inventaris)
                        &middot; No. Inventaris: {{ $record->no_inventaris }}
                    @endif
                </p>
            </div>

            <span @class([
                'shrink-0 rounded-full px-3 py-1 text-xs font-medium ring-1',
                $badge['class'],
            ]) style="{{ $badge['style'] }}">
                {{ $current['label'] }}
            </span>
        </div>

        <dl class="mt-3 grid grid-cols-1 gap-x-4 gap-y-1 text-xs text-gray-600 dark:text-gray-400 sm:grid-cols-2">
            <div class="flex gap-1">
                <dt class="text-gray-500">Tanggal dibuat:</dt>
                <dd class="font-medium text-gray-700 dark:text-gray-300">{{ $fmt($record->created_at) }}</dd>
            </div>
            <div class="flex gap-1">
                <dt class="text-gray-500">Pembaruan terakhir:</dt>
                <dd class="font-medium text-gray-700 dark:text-gray-300">{{ $fmt($record->updated_at) }}</dd>
            </div>
        </dl>

        <div class="mt-3">
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $progress }}%; background-color: #10b981;"></div>
            </div>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Progres alur kerja: {{ $progress }}%</p>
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
                        <span @class(['absolute left-[15px] top-9 h-[calc(100%-1.75rem)] w-0.5', $style['line']]) style="{{ $style['lineStyle'] }}"></span>
                    @endunless

                    <span @class(['relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full', $style['node']]) style="{{ $style['nodeStyle'] }}">
                        <x-filament::icon :icon="$step['icon']" class="h-4 w-4" style="width: 1rem; height: 1rem; min-width: 1rem; min-height: 1rem; stroke-width: 2; display: block;" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span @class(['text-sm', $style['title']])>
                                {{ $index + 1 }}. {{ $step['label'] }}
                            </span>
                            <span @class(['rounded-full px-2 py-0.5 text-[11px] font-medium', $style['chip']]) style="{{ $style['chipStyle'] }}">
                                {{ $style['chipLabel'] }}
                            </span>
                        </div>

                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $step['role'] }}</p>

                        @unless ($step['is_last'])
                            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">
                                <span class="text-gray-500">Masuk antrian:</span>
                                {{ $fmt($step['at'], $step['state'] === 'pending' ? 'belum ada tanggal' : 'tidak tercatat') }}
                            </p>
                        @endunless

                        <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400">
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
                            <div class="{{ $noteBox['note']['class'] }}" style="{{ $noteBox['note']['style'] }}">
                                <p class="font-semibold">Catatan</p>
                                <p class="mt-0.5 whitespace-pre-line">{{ $step['note'] }}</p>
                                @if ($step['note_by'])
                                    <p class="mt-0.5 opacity-75">— {{ $step['note_by'] }}</p>
                                @endif
                            </div>
                        @endif

                        @if ($step['return_note'])
                            <div class="{{ $noteBox['return']['class'] }}" style="{{ $noteBox['return']['style'] }}">
                                <p class="font-semibold">Alasan Pengembalian</p>
                                <p class="mt-0.5 whitespace-pre-line">{{ $step['return_note'] }}</p>
                                @if ($step['return_by'])
                                    <p class="mt-0.5 opacity-75">— {{ $step['return_by'] }}</p>
                                @endif
                            </div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>

    {{-- Tab 2: riwayat kronologis --}}
    {{-- display:none awal agar tidak berkedip sebelum Alpine aktif (tema tidak memuat CSS x-cloak) --}}
    <div x-show="tab === 'riwayat'" style="display: none">
        <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">Urut dari kejadian terbaru.</p>

        @if ($events->isEmpty())
            <p class="rounded-lg bg-gray-50 px-3 py-4 text-center text-xs text-gray-500 ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
                Belum ada riwayat perpindahan status untuk data ini.
            </p>
        @else
            <ul class="space-y-3">
                @foreach ($events as $event)
                    @php $evStyle = $eventStyles[$event->color] ?? $eventStyles['gray']; @endphp
                    <li class="flex gap-3">
                        <span @class([
                            'flex h-7 w-7 shrink-0 items-center justify-center rounded-full',
                            $evStyle['class'],
                        ]) style="{{ $evStyle['style'] }}">
                            <x-filament::icon :icon="$event->icon" class="h-4 w-4" style="width: 1rem; height: 1rem; min-width: 1rem; min-height: 1rem; stroke-width: 2; display: block;" />
                        </span>

                        <div class="min-w-0 flex-1 border-b border-gray-100 pb-3 dark:border-gray-800 last:border-0 last:pb-0">
                            <p class="text-sm text-gray-900 dark:text-gray-100">{{ $event->title }}</p>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                <span class="font-medium text-gray-600 dark:text-gray-300">{{ $fmt($event->created_at) }}</span>
                                @if ($event->actor)
                                    &middot; oleh {{ $event->actor }}
                                @endif
                            </p>

                            @if ($event->catatan)
                                @php $box = $noteBox[DataKoleksi::isReturnStatus($event->to_status) ? 'return' : 'note']; @endphp
                                <div class="{{ $box['class'] }}" style="{{ $box['style'] }}">
                                    <p class="font-semibold">{{ DataKoleksi::isReturnStatus($event->to_status) ? 'Alasan Pengembalian' : 'Catatan' }}</p>
                                    <p class="mt-0.5 whitespace-pre-line">{{ $event->catatan }}</p>
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
