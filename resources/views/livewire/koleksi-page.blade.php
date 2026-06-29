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
                                    <input type="checkbox" wire:model.live="selected_kelompok_koleksi" id="{{ $kelompok_koleksi->id }}" value="{{ $kelompok_koleksi->id }}" class="w-4 h-4 mr-2">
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
                    <div class="flex flex-wrap items-center ">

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
                                <div class="flex justify-center p-4 border-t border-gray-300 dark:border-gray-700">

                                    @auth
                                        @if(auth()->user()->hasRole('Pengunjung'))
                                            <span class="text-gray-400 text-sm">Pengunjung tidak dapat meminjam</span>
                                        @else
                                            <a wire:click.prevent='addToCart({{ $koleksi->id }})' href="#" class="text-gray-500 flex items-center space-x-2 dark:text-gray-400 hover:text-red-500 dark:hover:text-red-300">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="w-4 h-4 bi bi-cart3 " viewBox="0 0 16 16">
                                                    <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .49.598l-1 5a.5.5 0 0 1-.465.401l-9.397.472L4.415 11H13a.5.5 0 0 1 0 1H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5zM3.102 4l.84 4.479 9.144-.459L13.89 4H3.102zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2zm7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"></path>
                                                </svg><span wire:loading.remove wire:target='addToCart({{ $koleksi->id }})'>Tambah ke keranjang</span>
                                                <span wire:loading wire:target='addToCart({{ $koleksi->id }})'>Tambah...</span>
                                            </a>
                                        @endif
                                    @else
                                        <a wire:click.prevent='addToCart({{ $koleksi->id }})' href="#" class="text-gray-500 flex items-center space-x-2 dark:text-gray-400 hover:text-red-500 dark:hover:text-red-300">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="w-4 h-4 bi bi-cart3 " viewBox="0 0 16 16">
                                                <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .49.598l-1 5a.5.5 0 0 1-.465.401l-9.397.472L4.415 11H13a.5.5 0 0 1 0 1H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5zM3.102 4l.84 4.479 9.144-.459L13.89 4H3.102zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2zm7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"></path>
                                            </svg><span wire:loading.remove wire:target='addToCart({{ $koleksi->id }})'>Tambah ke keranjang</span>
                                            <span wire:loading wire:target='addToCart({{ $koleksi->id }})'>Tambah...</span>
                                        </a>
                                    @endauth

                                </div>
                            </div>
                        </div>
                        @endforeach

                        <!-- pagination start -->
                        <div class="flex justify-end mt-6">
                            {{ $data_koleksi->links() }}
                        </div>
                        <!-- pagination end -->
                    </div>
                </div>
            </div>
    </section>

</div>