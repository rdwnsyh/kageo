<div class="container mx-auto py-8">
    <div class="mb-4">
        <input
            type="text"
            wire:model.live="q"
            placeholder="Cari koleksi..."
            class="w-full px-4 py-2 border rounded-lg focus:ring focus:ring-blue-300 focus:outline-none">
    </div>

    <div class="w-full px-3 lg:w-3/4">

        <div class="flex flex-wrap items-center ">
            @if(!empty($q))
            @foreach ($data_koleksi as $koleksi)
            <div class="w-full px-3 mb-6 sm:w-1/2 md:w-1/3">
                <div class="border border-gray-300 dark:border-gray-700">
                    <div class="relative bg-gray-200">
                        <a wire:navigate href="{{ route('koleksi.show', array_merge(['id' => $koleksi->id], request()->query())) }}" class="">
                            @php
                                $gambarKoleksi = !empty($koleksi->gambar) && is_array($koleksi->gambar) ? array_filter($koleksi->gambar) : [];
                                $firstGambar = !empty($gambarKoleksi) ? reset($gambarKoleksi) : 'default.jpg';
                            @endphp
                            <img src="{{ url('storage', $firstGambar) }}" alt="{{ $koleksi->nama_koleksi }}" class="object-cover w-full h-56 mx-auto">
                        </a>
                    </div>
                    <div class="p-3 ">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <h3 class="text-xl font-medium dark:text-gray-400">
                                {{ $koleksi->nama_koleksi }}
                            </h3>
                        </div>
                        <p class="text-lg ">
                            <span class="text-green-600 dark:text-green-600">Lokasi ditemukan: {{ $koleksi->ditemukan }}, {{ $koleksi->pulau }}</span>
                        </p>
                    </div>
                </div>
            </div>
            @endforeach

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
</div>