<div class="w-full max-w-[85rem] py-10 px-4 sm:px-6 lg:px-8 mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-3xl font-bold text-slate-700 dark:text-white">Detail Peminjaman</h1>
            <p class="text-sm text-gray-500 mt-1">Nomor Peminjaman: <span class="font-semibold text-slate-800 dark:text-gray-200">{{ $loan->number }}</span></p>
        </div>
        <a href="{{ route('my-loans') }}" class="inline-flex items-center gap-x-2 text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-white bg-white dark:bg-slate-900 border border-gray-200 dark:border-gray-800 px-4 py-2 rounded-lg shadow-sm">
            <svg class="size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali ke Daftar Peminjaman
        </a>
    </div>

    <!-- Grid Info Cards -->
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        <!-- Pemohon -->
        <div class="flex flex-col bg-white border shadow-sm rounded-xl p-4 dark:bg-slate-900 dark:border-gray-800">
            <div class="flex gap-x-3 items-center">
                <div class="flex-shrink-0 flex justify-center items-center size-10 bg-blue-50 text-blue-600 rounded-lg dark:bg-blue-900/30 dark:text-blue-400">
                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <div class="grow min-w-0">
                    <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Pemohon</p>
                    <p class="text-sm font-medium text-gray-800 dark:text-gray-200 truncate">{{ $loan->user->name ?? '-' }}</p>
                </div>
            </div>
        </div>

        <!-- Tanggal Pengajuan -->
        <div class="flex flex-col bg-white border shadow-sm rounded-xl p-4 dark:bg-slate-900 dark:border-gray-800">
            <div class="flex gap-x-3 items-center">
                <div class="flex-shrink-0 flex justify-center items-center size-10 bg-purple-50 text-purple-600 rounded-lg dark:bg-purple-900/30 dark:text-purple-400">
                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="M8 2v4"/><path d="M16 2v4"/></svg>
                </div>
                <div class="grow min-w-0">
                    <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Tgl Pengajuan</p>
                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                        {{ $loan->loan_date ? \Carbon\Carbon::parse($loan->loan_date)->format('d-m-Y') : '-' }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Tanggal Mulai -->
        <div class="flex flex-col bg-white border shadow-sm rounded-xl p-4 dark:bg-slate-900 dark:border-gray-800">
            <div class="flex gap-x-3 items-center">
                <div class="flex-shrink-0 flex justify-center items-center size-10 bg-green-50 text-green-600 rounded-lg dark:bg-green-900/30 dark:text-green-400">
                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>
                </div>
                <div class="grow min-w-0">
                    <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Tgl Mulai</p>
                    <p class="text-sm font-semibold text-green-600 dark:text-green-400">
                        {{ $loan->start_date ? \Carbon\Carbon::parse($loan->start_date)->format('d-m-Y') : '-' }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Tanggal Selesai -->
        <div class="flex flex-col bg-white border shadow-sm rounded-xl p-4 dark:bg-slate-900 dark:border-gray-800">
            <div class="flex gap-x-3 items-center">
                <div class="flex-shrink-0 flex justify-center items-center size-10 bg-amber-50 text-amber-600 rounded-lg dark:bg-amber-900/30 dark:text-amber-400">
                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="m15 14-6 6"/><path d="m9 14 6 6"/></svg>
                </div>
                <div class="grow min-w-0">
                    <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Tgl Selesai</p>
                    <p class="text-sm font-semibold text-amber-600 dark:text-amber-400">
                        {{ $loan->end_date ? \Carbon\Carbon::parse($loan->end_date)->format('d-m-Y') : '-' }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Status -->
        <div class="flex flex-col bg-white border shadow-sm rounded-xl p-4 dark:bg-slate-900 dark:border-gray-800">
            <div class="flex gap-x-3 items-center">
                <div class="flex-shrink-0 flex justify-center items-center size-10 bg-slate-100 text-slate-600 rounded-lg dark:bg-slate-800 dark:text-slate-300">
                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h6"/><path d="m12 12 4 10 1.7-4.3L22 16Z"/></svg>
                </div>
                @php
                $status = '';
                if ($loan->status == 'Baru') {
                    $status = '<span class="bg-blue-500 py-1 px-3 rounded text-white shadow text-xs font-semibold">Baru</span>';
                } else if ($loan->status == 'Diproses') {
                    $status = '<span class="bg-yellow-500 py-1 px-3 rounded text-white shadow text-xs font-semibold">Diproses</span>';
                } else if ($loan->status == 'Disetujui') {
                    $status = '<span class="bg-green-500 py-1 px-3 rounded text-white shadow text-xs font-semibold">Disetujui</span>';
                } else if ($loan->status == 'Dikembalikan') {
                    $status = '<span class="bg-orange-500 py-1 px-3 rounded text-white shadow text-xs font-semibold">Dikembalikan</span>';
                } else if ($loan->status == 'Ditolak') {
                    $status = '<span class="bg-red-500 py-1 px-3 rounded text-white shadow text-xs font-semibold">Ditolak</span>';
                }
                @endphp
                <div class="grow min-w-0">
                    <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Status</p>
                    <div class="mt-1">{!! $status !!}</div>
                </div>
            </div>
        </div>

        <!-- Catatan -->
        <div class="flex flex-col bg-white border shadow-sm rounded-xl p-4 dark:bg-slate-900 dark:border-gray-800">
            <div class="flex gap-x-3 items-center">
                <div class="flex-shrink-0 flex justify-center items-center size-10 bg-indigo-50 text-indigo-600 rounded-lg dark:bg-indigo-900/30 dark:text-indigo-400">
                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </div>
                <div class="grow min-w-0">
                    <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Catatan</p>
                    <p class="text-xs font-medium text-gray-800 dark:text-gray-200 truncate" title="{{ $loan->notes }}">{{ $loan->notes ?? 'Tidak ada' }}</p>
                </div>
            </div>
        </div>
    </div>
    <!-- End Grid Info Cards -->

    <!-- Lokasi Peminjaman -->
    <div class="bg-white border shadow-sm rounded-xl p-4 mt-4 dark:bg-slate-900 dark:border-gray-800 flex gap-x-3 items-center">
        <div class="flex-shrink-0 flex justify-center items-center size-10 bg-rose-50 text-rose-600 rounded-lg dark:bg-rose-900/30 dark:text-rose-400">
            <svg class="size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
        </div>
        <div class="grow min-w-0">
            <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Lokasi Peminjaman</p>
            <p class="text-sm font-medium text-gray-800 dark:text-gray-200 break-words">{{ $loan->lokasi_peminjaman ?: '-' }}</p>
        </div>
    </div>

    <!-- Dokumen Lampiran (jika ada) -->
    @if ($loan->ktp || $loan->surat)
    <div class="bg-white border shadow-sm rounded-xl p-4 mt-4 dark:bg-slate-900 dark:border-gray-800 flex flex-wrap gap-4 items-center">
        <span class="text-xs uppercase font-semibold text-gray-500">Dokumen Lampiran:</span>
        @if ($loan->ktp)
            @php $ktpPath = str_replace('storage/', '', $loan->ktp); @endphp
            <a href="{{ url('storage', $ktpPath) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 dark:bg-blue-900/40 dark:text-blue-300 dark:border-blue-800 transition-colors">
                <svg class="size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
                Lihat Gambar KTP
            </a>
        @endif
        @if ($loan->surat)
            @php $suratPath = str_replace('storage/', '', $loan->surat); @endphp
            <a href="{{ url('storage', $suratPath) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-green-50 text-green-700 hover:bg-green-100 border border-green-200 dark:bg-green-900/40 dark:text-green-300 dark:border-green-800 transition-colors">
                <svg class="size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
                Lihat Surat Permohonan (PDF)
            </a>
        @endif
    </div>
    @endif

    <div class="flex flex-col md:flex-row gap-4 mt-6">
        <div class="md:w-3/4">
            <div class="bg-white overflow-x-auto rounded-lg shadow-md p-6 mb-4 dark:bg-slate-900">
                <h2 class="text-lg font-semibold mb-4 text-gray-800 dark:text-white">Daftar Barang Dipinjam</h2>
                <table class="w-full">
                    <thead>
                        <tr class="border-b dark:border-gray-700">
                            <th class="text-left font-semibold pb-3 text-gray-600 dark:text-gray-300">Koleksi</th>
                            <th class="text-left font-semibold pb-3 text-gray-600 dark:text-gray-300">Jumlah</th>
                            <th class="text-left font-semibold pb-3 text-gray-600 dark:text-gray-300">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @php
                        $totalJumlah = 0;
                        $totalDisetujui = 0;
                        $totalDiproses = 0;
                        $totalDitolak = 0;
                        @endphp
                        @foreach ($loan_items as $item)
                        @php
                        $totalJumlah += $item->jumlah;
                        if ($item->status == 'Disetujui') {
                            $totalDisetujui += $item->jumlah;
                        } elseif ($item->status == 'Ditolak') {
                            $totalDitolak += $item->jumlah;
                        } elseif ($item->status == 'Diproses') {
                            $totalDiproses += $item->jumlah;
                        }
                        @endphp
                        <tr wire:key="{{ $item->id }}">
                            <td class="py-4">
                                 <div class="flex items-center gap-4">
                                     @php
                                         $gambarItem = !empty($item->gambar) ? str_replace('storage/', '', $item->gambar) : 'default.jpg';
                                     @endphp
                                     <img class="h-16 w-16 object-cover rounded border border-gray-200 dark:border-gray-700" src="{{ url('storage', $gambarItem) }}" alt="{{ $item->nama_koleksi }}">
                                     <div class="flex flex-col">
                                         <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $item->nama_koleksi }}</span>
                                     </div>
                                 </div>
                            </td>
                            <td class="py-4">
                                <span class="text-gray-800 dark:text-gray-200 font-medium">{{ $item->jumlah }}</span>
                            </td>
                            <td class="py-4">
                                @php
                                    $statusClass = [
                                        'Diproses' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300',
                                        'Disetujui' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
                                        'Ditolak' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300'
                                    ];
                                    
                                    $statusIcon = [
                                        'Diproses' => '<svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                      </svg>',
                                        'Disetujui' => '<svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                       </svg>',
                                        'Ditolak' => '<svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                     </svg>'
                                    ];
                                @endphp
                                
                                <span class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-medium {{ $statusClass[$item->status] ?? 'bg-gray-100 text-gray-800' }}">
                                    {!! $statusIcon[$item->status] ?? '' !!}
                                    {{ $item->status }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="md:w-1/4">
            <div class="bg-white rounded-lg shadow-md p-6 dark:bg-slate-900">
                <h2 class="text-lg font-semibold mb-4 text-gray-800 dark:text-white">Ringkasan Persetujuan</h2>
                <hr class="my-2 dark:border-gray-700">
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600 dark:text-gray-400">Total Item</span>
                        <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $totalJumlah }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-green-600 dark:text-green-400">Disetujui</span>
                        <span class="font-semibold text-green-600 dark:text-green-400">{{ $totalDisetujui }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-yellow-600 dark:text-yellow-400">Diproses</span>
                        <span class="font-semibold text-yellow-600 dark:text-yellow-400">{{ $totalDiproses }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-red-600 dark:text-red-400">Ditolak</span>
                        <span class="font-semibold text-red-600 dark:text-red-400">{{ $totalDitolak }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>