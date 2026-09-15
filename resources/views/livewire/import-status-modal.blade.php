@php
    $activeTab = $activeTab ?? 'import';
    $showDeleteModal = $showDeleteModal ?? false;
    $showCancelModal = $showCancelModal ?? false;
@endphp

<div class="relative space-y-4" wire:poll.3s>
    <!-- Navigation Tabs -->
    <div class="border-b border-gray-200 dark:border-gray-700">
        <nav class="-mb-px flex space-x-6" aria-label="Tabs">
            @if ($canImport)
            <button type="button"
                    wire:click="setTab('import')"
                    class="py-2.5 px-1 border-b-2 font-medium text-sm flex items-center gap-2 transition {{ $activeTab === 'import' ? 'border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-200' }}">
                <x-heroicon-m-arrow-down-tray class="w-4 h-4" />
                <span>Proses Impor (Upload)</span>
                <span class="ml-1 py-0.5 px-2 text-xs rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
                    {{ count($imports) }}
                </span>
            </button>
            @endif

            @if ($canExport)
            <button type="button"
                    wire:click="setTab('export')"
                    class="py-2.5 px-1 border-b-2 font-medium text-sm flex items-center gap-2 transition {{ $activeTab === 'export' ? 'border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-200' }}">
                <x-heroicon-m-arrow-up-tray class="w-4 h-4" />
                <span>Proses Ekspor (Download)</span>
                <span class="ml-1 py-0.5 px-2 text-xs rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
                    {{ count($exports) }}
                </span>
            </button>
            @endif
        </nav>
    </div>

    <!-- TAB 1: IMPOR DATA KOLEKSI -->
    @if ($activeTab === 'import' && $canImport)
        @if ($imports->isEmpty())
            <div class="p-6 text-center text-gray-500 bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-dashed border-gray-200 dark:border-gray-700">
                <x-heroicon-o-document-magnifying-glass class="w-12 h-12 mx-auto mb-2 text-gray-400" />
                <p class="text-sm font-medium">Belum ada riwayat proses impor data koleksi.</p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($imports as $import)
                    @php
                        $total = max(1, (int) $import->total_rows);
                        $processed = min($total, (int) $import->processed_rows);
                        $percentage = round(($processed / $total) * 100);
                        $isCompleted = !is_null($import->completed_at) || $processed >= $total;
                        $failedCount = max(0, (int) $import->processed_rows - (int) $import->successful_rows);
                        $fname = $import->file_name ?? 'Berkas Data Koleksi';
                    @endphp

                    <div class="p-4 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-3 transition">
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1">
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                    <x-heroicon-m-document-text class="w-4 h-4 text-primary-600 dark:text-primary-400" />
                                    {{ $fname }}
                                </h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $import->created_at ? $import->created_at->format('d M Y, H:i:s') : '-' }}
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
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

                                @if (!$isCompleted)
                                    <button type="button"
                                            wire:click="promptCancel({{ $import->id }}, 'import', '{{ addslashes($fname) }}')"
                                            style="background-color: #fef3c7; color: #92400e; padding: 4px 10px; border-radius: 8px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;"
                                            title="Batalkan Impor">
                                        <x-heroicon-m-x-circle class="w-3.5 h-3.5" />
                                        Batalkan
                                    </button>
                                @endif

                                <button type="button"
                                        wire:click="promptDelete({{ $import->id }}, 'import', '{{ addslashes($fname) }}')"
                                        style="background-color: #fee2e2; color: #991b1b; padding: 6px 10px; border-radius: 8px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;"
                                        title="Hapus Riwayat">
                                    <x-heroicon-m-trash class="w-3.5 h-3.5" />
                                    Hapus
                                </button>
                            </div>
                        </div>

                        <!-- Progress Bar Component -->
                        <div class="space-y-1">
                            <div class="flex justify-between text-xs text-gray-600 dark:text-gray-300 font-medium">
                                <span>Progress Impor</span>
                                <span>{{ number_format($processed) }} / {{ number_format($total) }} Baris ({{ $percentage }}%)</span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5 overflow-hidden">
                                <div class="h-2.5 rounded-full transition-all duration-500 {{ $isCompleted ? ($failedCount > 0 ? 'bg-amber-500' : 'bg-emerald-500') : 'bg-primary-600' }}"
                                     style="width: {{ $percentage }}%">
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 pt-1">
                            <div class="flex gap-4">
                                <span class="text-emerald-600 dark:text-emerald-400 font-medium flex items-center gap-1">
                                    <x-heroicon-m-check-circle class="w-3.5 h-3.5" />
                                    {{ number_format($import->successful_rows) }} Berhasil
                                </span>
                                @if ($failedCount > 0)
                                    <span class="text-rose-600 dark:text-rose-400 font-medium flex items-center gap-1">
                                        <x-heroicon-m-x-circle class="w-3.5 h-3.5" />
                                        {{ number_format($failedCount) }} Gagal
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
    @endif

    <!-- TAB 2: EKSPOR DATA KOLEKSI -->
    @if ($activeTab === 'export' && $canExport)
        @if ($exports->isEmpty())
            <div class="p-6 text-center text-gray-500 bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-dashed border-gray-200 dark:border-gray-700">
                <x-heroicon-o-arrow-up-tray class="w-12 h-12 mx-auto mb-2 text-gray-400" />
                <p class="text-sm font-medium">Belum ada riwayat proses ekspor data koleksi.</p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($exports as $export)
                    @php
                        $total = max(1, (int) $export->total_rows);
                        $processed = min($total, (int) $export->processed_rows);
                        $percentage = round(($processed / $total) * 100);
                        $isCompleted = !is_null($export->completed_at) || $processed >= $total;
                        $failedCount = max(0, (int) $export->processed_rows - (int) $export->successful_rows);
                        $fname = $export->file_name ?? 'Berkas Ekspor Data Koleksi';
                    @endphp

                    <div class="p-4 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-3 transition">
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1">
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                    <x-heroicon-m-arrow-up-tray class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                                    {{ $fname }}
                                </h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $export->created_at ? $export->created_at->format('d M Y, H:i:s') : '-' }}
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($isCompleted)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                        100% Selesai
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 animate-pulse">
                                        Memproses ({{ $percentage }}%)
                                    </span>
                                @endif

                                @if (!$isCompleted)
                                    <button type="button"
                                            wire:click="promptCancel({{ $export->id }}, 'export', '{{ addslashes($fname) }}')"
                                            style="background-color: #fef3c7; color: #92400e; padding: 4px 10px; border-radius: 8px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;"
                                            title="Batalkan Ekspor">
                                        <x-heroicon-m-x-circle class="w-3.5 h-3.5" />
                                        Batalkan
                                    </button>
                                @endif

                                <button type="button"
                                        wire:click="promptDelete({{ $export->id }}, 'export', '{{ addslashes($fname) }}')"
                                        style="background-color: #fee2e2; color: #991b1b; padding: 6px 10px; border-radius: 8px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;"
                                        title="Hapus Riwayat">
                                    <x-heroicon-m-trash class="w-3.5 h-3.5" />
                                    Hapus
                                </button>
                            </div>
                        </div>

                        <!-- Progress Bar Component -->
                        <div class="space-y-1">
                            <div class="flex justify-between text-xs text-gray-600 dark:text-gray-300 font-medium">
                                <span>Progress Ekspor</span>
                                <span>{{ number_format($processed) }} / {{ number_format($total) }} Baris ({{ $percentage }}%)</span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5 overflow-hidden">
                                <div class="h-2.5 rounded-full transition-all duration-500 {{ $isCompleted ? 'bg-emerald-500' : 'bg-primary-600' }}"
                                     style="width: {{ $percentage }}%">
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 pt-1">
                            <span class="text-emerald-600 dark:text-emerald-400 font-medium flex items-center gap-1">
                                <x-heroicon-m-check-circle class="w-3.5 h-3.5" />
                                {{ number_format($export->successful_rows) }} Baris Diekspor
                            </span>

                            @if ($isCompleted && class_exists('\Filament\Actions\Exports\Http\Controllers\DownloadExportController'))
                                <a href="{{ route('filament.exports.download', ['export' => $export]) }}"
                                   target="_blank"
                                   style="background-color: #059669; color: #ffffff; padding: 4px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                    <x-heroicon-m-arrow-down-tray class="w-3.5 h-3.5" />
                                    Unduh Hasil Ekspor
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    <!-- MODAL CONFIRMATION OVERLAY UI: DELETE -->
    @if ($showDeleteModal)
        <div class="fixed inset-0 z-[99999] flex items-center justify-center p-4 bg-gray-900/80 backdrop-blur-xs animate-fadeIn" style="z-index: 99999;">
            <div class="w-full max-w-md p-6 bg-white dark:bg-gray-800 rounded-2xl shadow-2xl space-y-4 border border-gray-200 dark:border-gray-700" style="background-color: #ffffff; color: #111827;">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-full" style="background-color: #fee2e2; color: #dc2626;">
                        <x-heroicon-m-trash class="w-6 h-6" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white" style="color: #111827 !important;">
                            Konfirmasi Hapus Riwayat
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400" style="color: #6b7280 !important;">
                            {{ $deletingType === 'import' ? 'Riwayat Impor' : 'Riwayat Ekspor' }}
                        </p>
                    </div>
                </div>

                <p class="text-sm text-gray-700 dark:text-gray-200 leading-relaxed" style="color: #374151 !important;">
                    Apakah Anda yakin ingin menghapus <strong>catatan log {{ $deletingType === 'import' ? 'impor' : 'ekspor' }}</strong> untuk berkas <strong class="font-bold text-gray-900 dark:text-white" style="color: #111827 !important;">"{{ $deletingFileName }}"</strong>?
                </p>

                <p class="text-xs text-gray-600 dark:text-gray-300 p-3 rounded-lg border border-amber-200 bg-amber-50/60 dark:bg-amber-950/30" style="color: #92400e !important; background-color: #fef3c7;">
                    ℹ️ <strong>Informasi:</strong> Tindakan ini hanya menghapus catatan log riwayat di daftar ini. Data koleksi yang sudah berhasil di-import ke database <strong>TIDAK akan ikut terhapus</strong>.
                </p>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                    <button type="button"
                            wire:click="closeModals"
                            style="background-color: #4b5563 !important; color: #ffffff !important; font-weight: 600; padding: 8px 18px; border-radius: 8px; font-size: 13px; border: none; cursor: pointer;">
                        Batal
                    </button>

                    <button type="button"
                            wire:click="confirmDelete"
                            style="background-color: #dc2626 !important; color: #ffffff !important; font-weight: 600; padding: 8px 18px; border-radius: 8px; font-size: 13px; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                        <x-heroicon-m-trash class="w-4 h-4" />
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL CONFIRMATION OVERLAY UI: CANCEL -->
    @if ($showCancelModal)
        <div class="fixed inset-0 z-[99999] flex items-center justify-center p-4 bg-gray-900/80 backdrop-blur-xs animate-fadeIn" style="z-index: 99999;">
            <div class="w-full max-w-md p-6 bg-white dark:bg-gray-800 rounded-2xl shadow-2xl space-y-4 border border-gray-200 dark:border-gray-700" style="background-color: #ffffff; color: #111827;">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-full" style="background-color: #fef3c7; color: #d97706;">
                        <x-heroicon-m-exclamation-triangle class="w-6 h-6" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white" style="color: #111827 !important;">
                            Konfirmasi Pembatalan Proses
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400" style="color: #6b7280 !important;">
                            {{ $cancelingType === 'import' ? 'Proses Impor' : 'Proses Ekspor' }}
                        </p>
                    </div>
                </div>

                <p class="text-sm text-gray-700 dark:text-gray-200 leading-relaxed" style="color: #374151 !important;">
                    Apakah Anda yakin ingin membatalkan proses pengolahan untuk berkas <strong class="font-bold text-gray-900 dark:text-white" style="color: #111827 !important;">"{{ $cancelingFileName }}"</strong>?
                    Proses pengolahan baris berikutnya akan langsung dihentikan.
                </p>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                    <button type="button"
                            wire:click="closeModals"
                            style="background-color: #4b5563 !important; color: #ffffff !important; font-weight: 600; padding: 8px 18px; border-radius: 8px; font-size: 13px; border: none; cursor: pointer;">
                        Kembali
                    </button>

                    <button type="button"
                            wire:click="confirmCancel"
                            style="background-color: #d97706 !important; color: #ffffff !important; font-weight: 600; padding: 8px 18px; border-radius: 8px; font-size: 13px; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                        <x-heroicon-m-x-circle class="w-4 h-4" />
                        Ya, Batalkan
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
