<div class="container mx-auto py-8">
    <div class="mb-4">
        <input
            type="text"
            wire:model.live="q"
            placeholder="Cari koleksi..."
            class="w-full px-4 py-2 border rounded-lg focus:ring focus:ring-blue-300 focus:outline-none">
    </div>

    <div class="w-full">
        @if(!empty($q))
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 bg-white dark:bg-gray-900 p-4 border border-gray-200 dark:border-gray-800 rounded-lg shadow-sm">
                <div class="text-sm text-gray-600 dark:text-gray-400">
                    Menampilkan <span class="font-semibold text-gray-900 dark:text-gray-200">{{ $data_koleksi->firstItem() ?? 0 }}</span> - <span class="font-semibold text-gray-900 dark:text-gray-200">{{ $data_koleksi->lastItem() ?? 0 }}</span> dari <span class="font-semibold text-gray-900 dark:text-gray-200">{{ $data_koleksi->total() }}</span> koleksi
                </div>
                <div class="flex items-center gap-2">
                    <label for="perPage" class="text-sm font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap">Tampilkan per halaman:</label>
                    <select id="perPage" wire:model.live="perPage" class="py-1.5 px-3 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-1 focus:ring-rose-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                        <option value="12">12</option>
                        <option value="24">24</option>
                        <option value="36">36</option>
                        <option value="48">48</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap -mx-3 items-stretch">
                @foreach ($data_koleksi as $koleksi)
                <div class="w-full px-3 mb-6 sm:w-1/2 md:w-1/3 flex">
                    <div class="w-full flex flex-col justify-between border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 rounded-lg overflow-hidden shadow-sm hover:shadow-md transition duration-200">
                        <div>
                            <div class="relative bg-gray-200 aspect-[4/3] overflow-hidden">
                                <a href="{{ route('koleksi.show', array_merge(['uuid' => $koleksi->uuid], request()->query())) }}" class="block w-full h-full">
                                    @php
                                        $gambarKoleksi = !empty($koleksi->gambar) && is_array($koleksi->gambar) ? array_filter($koleksi->gambar) : [];
                                        $firstGambar = !empty($gambarKoleksi) ? reset($gambarKoleksi) : 'default.jpg';
                                    @endphp
                                    <img src="{{ \App\Support\Uploads::url($firstGambar) }}" alt="{{ $koleksi->nama_koleksi }}" class="object-cover w-full h-56 mx-auto hover:scale-105 transition duration-300">
                                </a>
                            </div>
                            <div class="p-4">
                                <h3 class="text-base font-semibold text-gray-900 dark:text-gray-200 line-clamp-2 leading-snug mb-2" title="{{ $koleksi->nama_koleksi }}">
                                    {{ $koleksi->nama_koleksi }}
                                </h3>
                                @if(!empty($koleksi->deskripsi_koleksi))
                                    <p class="text-xs text-gray-600 dark:text-gray-400 line-clamp-2 mb-2" title="{{ $koleksi->deskripsi_koleksi }}">
                                        {{ $koleksi->deskripsi_koleksi }}
                                    </p>
                                @endif
                                <p class="text-xs font-medium text-emerald-600 dark:text-emerald-400 line-clamp-1" title="{{ $koleksi->ditemukan }}, {{ $koleksi->pulau }}">
                                    📍 Lokasi: {{ $koleksi->ditemukan ?? '-' }}, {{ $koleksi->pulau ?? '-' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <!-- pagination start -->
            <div class="flex justify-end mt-6">
                {{ $data_koleksi->links() }}
            </div>
            <!-- pagination end -->
        @else
            <p class="text-gray-500">Masukkan kata kunci untuk mencari koleksi.</p>
        @endif
    </div>
</div>