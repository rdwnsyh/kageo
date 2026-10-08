<div class="w-full max-w-[85rem] py-10 px-4 sm:px-6 lg:px-8 mx-auto">
    <div class="container mx-auto px-4">
        <div class="mb-6 border-b pb-4">
            <h1 class="text-xl font-semibold">Daftar Pinjam</h1>
            <p class="text-sm text-gray-500 mt-1">Koleksi yang akan Anda ajukan untuk dipinjam. Periksa kembali daftar ini sebelum mengajukan peminjaman.</p>
        </div>

        <div class="flex flex-col md:flex-row gap-6">
            <!-- Daftar Koleksi -->
            <div class="md:w-2/3 lg:w-3/4">
                <div class="bg-white rounded-lg shadow-md">
                    <div class="flex items-center justify-between px-6 py-4 border-b">
                        <h2 class="font-semibold text-gray-800">Koleksi Dipilih</h2>
                        <span class="text-sm text-gray-500">{{ count($cart_items) }} koleksi</span>
                    </div>

                    <ul class="divide-y">
                        @forelse ($cart_items as $index => $item)
                        <li wire:key="{{ $item['koleksi_id'] }}" class="flex items-center gap-4 px-6 py-4">
                            <span class="w-6 text-sm text-gray-400 text-right">{{ $index + 1 }}.</span>
                            @php
                                $gambarItem = !empty($item['gambar']) ? $item['gambar'] : 'default.jpg';
                            @endphp
                            <img class="h-16 w-16 flex-shrink-0 object-cover rounded" src="{{ \App\Support\Uploads::url($gambarItem) }}" alt="{{ $item['nama_koleksi'] }}">
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-gray-800 truncate">{{ $item['nama_koleksi'] }}</p>
                                <p class="text-sm text-gray-500">{{ $item['jumlah'] }} unit</p>
                            </div>
                            <button wire:click="removeItem({{ $item['koleksi_id'] }})" class="inline-flex items-center gap-1 text-sm text-gray-500 border border-gray-300 rounded-lg px-3 py-1.5 hover:bg-red-50 hover:text-red-600 hover:border-red-300">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                                <span wire:loading.remove wire:target="removeItem({{ $item['koleksi_id'] }})">Batalkan</span>
                                <span wire:loading wire:target="removeItem({{ $item['koleksi_id'] }})">Membatalkan...</span>
                            </button>
                        </li>
                        @empty
                        <li class="px-6 py-12 text-center">
                            <p class="text-lg font-semibold text-slate-500">Belum ada koleksi yang dipilih</p>
                            <a href="{{ route('koleksi') }}" class="inline-block mt-3 text-blue-600 hover:underline">Cari koleksi untuk dipinjam</a>
                        </li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <!-- Ringkasan Peminjaman -->
            <div class="md:w-1/3 lg:w-1/4">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-lg font-semibold mb-4">Ringkasan Peminjaman</h2>
                    <div class="flex justify-between text-sm py-2 border-t">
                        <span class="text-gray-600">Jumlah koleksi</span>
                        <span class="font-semibold">{{ $grand_total }}</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Pengajuan akan diverifikasi oleh petugas sebelum koleksi dapat dipinjam.</p>
                    @if (!empty($cart_items))
                        @auth
                            @if(auth()->user()->hasAnyRole(['Peminjam', 'Administrator']))
                                <a href="{{ route('checkout') }}" class="bg-blue-500 block text-center text-white py-2 px-4 rounded-lg mt-4 w-full hover:bg-blue-600">Ajukan Peminjaman</a>
                            @else
                                <button class="bg-gray-400 block text-center text-white py-2 px-4 rounded-lg mt-4 w-full cursor-not-allowed" disabled>Anda tidak memiliki akses untuk melakukan peminjaman</button>
                            @endif
                        @else
                            <a href="{{ route('checkout') }}" class="bg-blue-500 block text-center text-white py-2 px-4 rounded-lg mt-4 w-full hover:bg-blue-600">Ajukan Peminjaman</a>
                        @endauth
                    @endif
                    <a href="{{ route('koleksi') }}" class="block text-center text-sm text-blue-600 hover:underline mt-3">+ Tambah koleksi lain</a>
                </div>
            </div>
        </div>
    </div>
</div>
