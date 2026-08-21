<x-filament-panels::page>
    {{-- Filter --}}
    {{ $this->filtersForm }}

    {{-- Pintasan rentang tanggal --}}
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-sm text-gray-500 dark:text-gray-400">Pintasan:</span>

        @foreach ([
            'hari_ini'   => 'Hari Ini',
            'minggu_ini' => 'Minggu Ini',
            'bulan_ini'  => 'Bulan Ini',
            'bulan_lalu' => 'Bulan Lalu',
            'tahun_ini'  => 'Tahun Ini',
        ] as $periode => $label)
            <x-filament::button
                size="xs"
                color="gray"
                wire:click="terapkanPeriode('{{ $periode }}')"
                wire:loading.attr="disabled"
            >
                {{ $label }}
            </x-filament::button>
        @endforeach
    </div>

    {{-- Statistik & grafik --}}
    <x-filament-widgets::widgets
        :columns="['default' => 1, 'lg' => 2]"
        :data="['filters' => $this->filters]"
        :widgets="$this->getLaporanWidgets()"
    />

    @php
        $stages           = $this->getStages();
        $ringkasanPetugas = $this->getRingkasanPetugas();
        $ringkasanKelompok = $this->getRingkasanKelompok();
    @endphp

    {{-- Rincian per petugas --}}
    <x-filament::section
        icon="heroicon-o-user-group"
        :heading="'Rincian Progres per Petugas'"
        :description="'Periode ' . $this->getPeriodeLabel()"
    >
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-left dark:border-white/10">
                        <th class="px-3 py-2 font-medium text-gray-700 dark:text-gray-200">Petugas</th>
                        <th class="px-3 py-2 font-medium text-gray-700 dark:text-gray-200">Peran</th>
                        <th class="px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-200">Data Diinput</th>
                        @foreach ($stages as $stage)
                            <th class="px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-200">{{ $stage['label'] }}</th>
                        @endforeach
                        <th class="px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-200">Aksi Workflow</th>
                        <th class="px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-200">Aktivitas Terakhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($ringkasanPetugas as $row)
                        <tr>
                            <td class="px-3 py-2 font-medium text-gray-950 dark:text-white">{{ $row['nama'] }}</td>
                            <td class="px-3 py-2 text-gray-600 dark:text-gray-400">{{ $row['peran'] }}</td>
                            <td class="px-3 py-2 text-right font-semibold text-gray-950 dark:text-white">
                                {{ number_format($row['total'], 0, ',', '.') }}
                            </td>
                            @foreach ($stages as $key => $stage)
                                <td class="px-3 py-2 text-right text-gray-600 dark:text-gray-400">
                                    {{ number_format($row['stages'][$key] ?? 0, 0, ',', '.') }}
                                </td>
                            @endforeach
                            <td class="px-3 py-2 text-right text-gray-600 dark:text-gray-400">
                                {{ number_format($row['aksi'], 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-2 text-right text-gray-600 dark:text-gray-400">
                                {{ $row['terakhir']?->translatedFormat('d M Y H:i') ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($stages) + 5 }}" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">
                                Tidak ada aktivitas petugas pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    {{-- Rincian per kelompok koleksi --}}
    <x-filament::section
        icon="heroicon-o-rectangle-group"
        :heading="'Rincian Progres per Kelompok Koleksi'"
        :description="'Periode ' . $this->getPeriodeLabel()"
    >
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-left dark:border-white/10">
                        <th class="px-3 py-2 font-medium text-gray-700 dark:text-gray-200">Kelompok Koleksi</th>
                        <th class="px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-200">Total</th>
                        @foreach ($stages as $stage)
                            <th class="px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-200">{{ $stage['label'] }}</th>
                        @endforeach
                        <th class="px-3 py-2 font-medium text-gray-700 dark:text-gray-200">Ketuntasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($ringkasanKelompok as $row)
                        <tr>
                            <td class="px-3 py-2 font-medium text-gray-950 dark:text-white">{{ $row['nama'] }}</td>
                            <td class="px-3 py-2 text-right font-semibold text-gray-950 dark:text-white">
                                {{ number_format($row['total'], 0, ',', '.') }}
                            </td>
                            @foreach ($stages as $key => $stage)
                                <td class="px-3 py-2 text-right text-gray-600 dark:text-gray-400">
                                    {{ number_format($row['stages'][$key] ?? 0, 0, ',', '.') }}
                                </td>
                            @endforeach
                            <td class="px-3 py-2">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 w-24 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                        <div class="h-full rounded-full bg-success-500" style="width: {{ $row['persen_selesai'] }}%"></div>
                                    </div>
                                    <span class="text-xs text-gray-600 dark:text-gray-400">{{ $row['persen_selesai'] }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($stages) + 3 }}" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">
                                Tidak ada data koleksi yang diinput pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
