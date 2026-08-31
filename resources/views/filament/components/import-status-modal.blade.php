<div class="space-y-4" wire:poll.3s>
    @php
        $imports = \Filament\Actions\Imports\Models\Import::query()
            ->latest()
            ->take(10)
            ->get();
    @endphp

    @if ($imports->isEmpty())
        <div class="p-6 text-center text-gray-500 bg-gray-50 dark:bg-gray-800 rounded-xl">
            <x-heroicon-o-document-magnifying-glass class="w-12 h-12 mx-auto mb-2 text-gray-400" />
            <p class="text-sm font-medium">Belum ada riwayat proses impor data koleksi.</p>
        </div>
    @else
        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            @foreach ($imports as $import)
                @php
                    $total = max(1, (int) $import->total_rows);
                    $processed = min($total, (int) $import->processed_rows);
                    $percentage = round(($processed / $total) * 100);
                    $isCompleted = !is_null($import->completed_at) || $processed >= $total;
                    $failedCount = $import->getFailedRowsCount();
                @endphp

                <div class="py-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                <x-heroicon-m-document-text class="w-4 h-4 text-primary-600" />
                                {{ $import->file_name ?? 'File Data Koleksi' }}
                            </h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                {{ $import->created_at ? $import->created_at->format('d M Y, H:i:s') : '-' }}
                            </p>
                        </div>

                        <div>
                            @if ($isCompleted)
                                @if ($failedCount > 0)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                        Selesai (Ada Gagal)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                        100% Selesai
                                    </span>
                                @endif
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 animate-pulse">
                                    Memproses ({{ $percentage }}%)
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Progress Bar Component -->
                    <div class="space-y-1">
                        <div class="flex justify-between text-xs text-gray-600 dark:text-gray-300 font-medium">
                            <span>Progress Upload</span>
                            <span>{{ number_format($processed) }} / {{ number_format($total) }} Baris ({{ $percentage }}%)</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5 overflow-hidden">
                            <div class="h-2.5 rounded-full transition-all duration-500 {{ $isCompleted ? ($failedCount > 0 ? 'bg-amber-500' : 'bg-emerald-500') : 'bg-primary-600' }}"
                                 style="width: {{ $percentage }}%">
                            </div>
                        </div>
                    </div>

                    <!-- Rincian Berhasil / Gagal -->
                    <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                        <div class="flex gap-4">
                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">
                                ✓ {{ number_format($import->successful_rows) }} Berhasil
                            </span>
                            @if ($failedCount > 0)
                                <span class="text-rose-600 dark:text-rose-400 font-medium">
                                    ✗ {{ number_format($failedCount) }} Gagal
                                </span>
                            @endif
                        </div>

                        @if ($failedCount > 0 && class_exists('\Filament\Actions\Imports\Http\Controllers\DownloadFailedRowsController'))
                            <a href="{{ route('filament.imports.failed-rows.download', ['import' => $import]) }}"
                               target="_blank"
                               class="text-xs text-rose-600 hover:text-rose-800 dark:text-rose-400 font-medium underline flex items-center gap-1">
                                <x-heroicon-m-arrow-down-tray class="w-3 h-3" />
                                Unduh Baris Gagal
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
