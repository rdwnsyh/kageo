<div class="w-full max-w-[85rem] pt-2 pb-10 px-4 sm:px-6 lg:px-8 mx-auto">
    <section class="pt-4 pb-10 bg-gray-50 font-poppins dark:bg-gray-800 rounded-lg">
        <div class="px-4 pt-2 pb-4 mx-auto max-w-7xl lg:py-6 md:px-6">
            <div class="flex flex-wrap mb-24 -mx-3">
                <div class="w-full pr-2 lg:w-1/4 lg:block lg:sticky lg:top-24 lg:self-start">
                    <!-- Search Input -->
                    <div class="p-4 mb-5 bg-white border border-gray-200 dark:border-gray-900 dark:bg-gray-900">
                        <h2 class="text-2xl font-bold dark:text-gray-400"> Cari Koleksi</h2>
                        <div class="w-16 pb-2 mb-6 border-b border-rose-600 dark:border-gray-400"></div>
                        <input type="text" wire:model.live="search" placeholder="Masukkan kata kunci..." class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-rose-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                    </div>

                    <div class="p-4 mb-5 bg-white border border-gray-200 dark:border-gray-900 dark:bg-gray-900">
                        <h2 class="text-2xl font-bold dark:text-gray-400"> Kelompok Koleksi</h2>
                        <div class="w-16 pb-2 mb-6 border-b border-rose-600 dark:border-gray-400"></div>
                        <ul>
                            @foreach ($kelompok_koleksis as $kelompok_koleksi)
                            <li class="mb-4">
                                <label for="{{ $kelompok_koleksi->id }}" class="flex items-center dark:text-gray-400 ">
                                    <input type="checkbox" wire:model.live="selected_kelompok_koleksi" id="{{ $kelompok_koleksi->id }}" value="{{ $kelompok_koleksi->uuid }}" class="w-4 h-4 mr-2">
                                    <span class="text-lg">{{ $kelompok_koleksi->name }}</span>
                                </label>
                            </li>
                            @endforeach

                        </ul>

                        <div class="mt-4 border-t border-gray-200 dark:border-gray-700 pt-4">
                            <button wire:click="resetFilters" class="w-full py-2 px-3 bg-red-50 border border-red-200 text-red-600 hover:bg-red-100 dark:bg-neutral-800 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-700 rounded-lg text-sm font-semibold transition duration-200">
                                Reset Filter & Pencarian
                            </button>
                        </div>
                    </div>

                </div>
                <div class="w-full px-3 lg:w-3/4">
                    <!-- Top Toolbar: Items Count & Per Page Selector -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 bg-white dark:bg-gray-900 p-4 border border-gray-200 dark:border-gray-800 rounded-lg shadow-sm">
                        <div class="text-sm text-gray-600 dark:text-gray-400">
                            Menampilkan <span class="font-semibold text-gray-900 dark:text-gray-200">{{ $data_koleksi->firstItem() ?? 0 }}</span> - <span class="font-semibold text-gray-900 dark:text-gray-200">{{ $data_koleksi->lastItem() ?? 0 }}</span> dari <span class="font-semibold text-gray-900 dark:text-gray-200">{{ $data_koleksi->total() }}</span> koleksi
                        </div>
                        <div class="flex items-center gap-2">
                            <label for="perPage" class="text-sm font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap">Tampilkan per halaman:</label>
                            <select id="perPage" wire:model.live="perPage" class="py-1.5 px-3 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-1 focus:ring-rose-500 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                                <option value="9">9</option>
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
                                        <p class="flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400" title="{{ $koleksi->kelompokKoleksi?->name }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 flex-shrink-0">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                                            </svg>
                                            <span class="truncate">Kelompok Koleksi: {{ $koleksi->kelompokKoleksi?->name ?? '-' }}</span>
                                        </p>
                                    </div>
                                </div>
                                @auth
                                <div class="flex justify-center p-3 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 mt-auto">
                                        @if(auth()->user()->hasRole('Pengunjung'))
                                            <span class="text-gray-400 text-xs">Pengunjung tidak dapat meminjam</span>
                                        @else
                                            <a wire:click.prevent='addToCart({{ $koleksi->id }})' href="#" class="text-gray-600 flex items-center space-x-2 dark:text-gray-300 hover:text-red-600 dark:hover:text-red-400 font-medium text-sm">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg><span wire:loading.remove wire:target='addToCart({{ $koleksi->id }})'>Pinjam Koleksi</span>
                                                <span wire:loading wire:target='addToCart({{ $koleksi->id }})'>Memproses...</span>
                                            </a>
                                        @endif
                                </div>
                                @endauth
                            </div>
                        </div>
                        @endforeach

                    </div>
                    <!-- pagination start -->
                    <div class="flex justify-end mt-6">
                        {{ $data_koleksi->links() }}
                    </div>
                    <!-- pagination end -->
                </div>
            </div>
    </section>

</div>