<div class="w-full max-w-[85rem] py-10 px-4 sm:px-6 lg:px-8 mx-auto">
    <h1 class="text-4xl font-bold text-slate-500">Detail Peminjaman</h1>

    <!-- Grid -->
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mt-5">
        <!-- Card -->
        <div class="flex flex-col bg-white border shadow-sm rounded-xl dark:bg-slate-900 dark:border-gray-800">
            <div class="p-4 md:p-5 flex gap-x-4">
                <div class="flex-shrink-0 flex justify-center items-center size-[46px] bg-gray-100 rounded-lg dark:bg-gray-800">
                    <svg class="flex-shrink-0 size-5 text-gray-600 dark:text-gray-400" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                </div>

                <div class="grow">
                    <div class="flex items-center gap-x-2">
                        <p class="text-xs uppercase tracking-wide text-gray-500">
                            Customer
                        </p>
                    </div>
                    <div class="mt-1 flex items-center gap-x-2">
                        <div>{{ $my_loan->user->name }}</div>
                    </div>
                </div>
            </div>
        </div>
        <!-- End Card -->

        <!-- Card -->
        <div class="flex flex-col bg-white border shadow-sm rounded-xl dark:bg-slate-900 dark:border-gray-800">
            <div class="p-4 md:p-5 flex gap-x-4">
                <div class="flex-shrink-0 flex justify-center items-center size-[46px] bg-gray-100 rounded-lg dark:bg-gray-800">
                    <svg class="flex-shrink-0 size-5 text-gray-600 dark:text-gray-400" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 22h14" />
                        <path d="M5 2h14" />
                        <path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22" />
                        <path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2" />
                    </svg>
                </div>

                <div class="grow">
                    <div class="flex items-center gap-x-2">
                        <p class="text-xs uppercase tracking-wide text-gray-500">
                            Tanggal Peminjaman
                        </p>
                    </div>
                    <div class="mt-1 flex items-center gap-x-2">
                        <h3 class="text-xl font-medium text-gray-800 dark:text-gray-200">
                            {{ \Carbon\Carbon::parse($loan->loan_date)->format('d-m-Y') }}
                        </h3>
                    </div>
                </div>
            </div>
        </div>
        <!-- End Card -->

        <!-- Card -->
        <div class="flex flex-col bg-white border shadow-sm rounded-xl dark:bg-slate-900 dark:border-gray-800">
            <div class="p-4 md:p-5 flex gap-x-4">
                <div class="flex-shrink-0 flex justify-center items-center size-[46px] bg-gray-100 rounded-lg dark:bg-gray-800">
                    <svg class="flex-shrink-0 size-5 text-gray-600 dark:text-gray-400" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 11V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h6" />
                        <path d="m12 12 4 10 1.7-4.3L22 16Z" />
                    </svg>
                </div>
                @php
                $status = '';
                if ($loan->status == 'Baru') {
                $status = '<span class="bg-blue-500 py-1 px-3 rounded text-white shadow">Baru</span>';
                }else if ($loan->status == 'Diproses') {
                $status = '<span class="bg-yellow-500 py-1 px-3 rounded text-white shadow">Diproses</span>';
                }else if ($loan->status == 'Disetujui') {
                $status = '<span class="bg-green-500 py-1 px-3 rounded text-white shadow">Disetujui</span>';
                }else if ($loan->status == 'Dikembalikan') {
                $status = '<span class="bg-orange-500 py-1 px-3 rounded text-white shadow">Dikembalikan</span>';
                }else if ($loan->status == 'Ditolak') {
                $status = '<span class="bg-red-500 py-1 px-3 rounded text-white shadow">Ditolak</span>';
                }
                @endphp
                <div class="grow">
                    <div class="flex items-center gap-x-2">
                        <p class="text-xs uppercase tracking-wide text-gray-500">
                            Status
                        </p>
                    </div>
                    <div class="mt-1 flex items-center gap-x-2">
                        {!! $status !!}
                    </div>
                </div>
            </div>
        </div>
        <!-- End Card -->

        <!-- Card -->
        <div class="flex flex-col bg-white border shadow-sm rounded-xl dark:bg-slate-900 dark:border-gray-800">
            <div class="p-4 md:p-5 flex gap-x-4">
                <div class="flex-shrink-0 flex justify-center items-center size-[46px] bg-gray-100 rounded-lg dark:bg-gray-800">
                    <svg class="flex-shrink-0 size-5 text-gray-600 dark:text-gray-400" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                </div>

                <div class="grow">
                    <div class="flex items-center gap-x-2">
                        <p class="text-xs uppercase tracking-wide text-gray-500">
                            Catatan
                        </p>
                    </div>
                    <div class="mt-1 flex items-center gap-x-2">
                        <div>{{ $loan->notes ?? 'Tidak ada catatan' }}</div>
                    </div>
                </div>
            </div>
        </div>
        <!-- End Card -->

    </div>
    <!-- End Grid -->

    <div class="flex flex-col md:flex-row gap-4 mt-4">
        <div class="md:w-3/4">
            <div class="bg-white overflow-x-auto rounded-lg shadow-md p-6 mb-4">
                <table class="w-full">
                    <thead>
                        <tr>
                            <th class="text-left font-semibold">Koleksi</th>
                            <th class="text-left font-semibold">Jumlah</th>
                            <th class="text-left font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody>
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
                                @if (!empty($item->gambar))
                                    <img class="h-16 w-16 mb-2" src="{{ url('storage', $item->gambar) }}" alt="{{ $item->koleksi->nama_koleksi }}">
                                    @else
                                    <img class="h-16 w-16 mb-2" src="{{ url('storage/default.jpg') }}" alt="Default Image">
                                    @endif
                                    <div class="flex flex-col">
                                        <span class="font-semibold">{{ $item->nama_koleksi }}</span>
                                        <!-- <span class="text-sm text-gray-500">{{ $item->koleksi->no_inventaris }}</span> -->
                                    </div>
                                </div>
                            </td>
                            <td class="py-4">
                                <span class="text-center w-8">{{ $item->jumlah }}</span>
                            </td>
                            <td class="py-4">
                                @php
                                    $statusClass = [
                                        'Diproses' => 'bg-yellow-100 text-yellow-800',
                                        'Disetujui' => 'bg-green-100 text-green-800',
                                        'Ditolak' => 'bg-red-100 text-red-800'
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
                                
                                <span class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-medium {{ $statusClass[$item->status] }}">
                                    {!! $statusIcon[$item->status] !!}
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
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-lg font-semibold mb-4">Ringkasan Persetujuan</h2>
                <hr class="my-2">
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Total Item</span>
                        <span class="font-semibold">{{ $totalJumlah }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-green-600">Disetujui</span>
                        <span class="font-semibold text-green-600">{{ $totalDisetujui }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-yellow-600">Diproses</span>
                        <span class="font-semibold text-yellow-600">{{ $totalDiproses }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-red-600">Ditolak</span>
                        <span class="font-semibold text-red-600">{{ $totalDitolak }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>