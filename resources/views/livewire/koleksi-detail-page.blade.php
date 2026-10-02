<div class="w-full max-w-[85rem] py-10 px-4 sm:px-6 lg:px-8 mx-auto">
    <section class="overflow-hidden bg-white py-11 font-poppins dark:bg-gray-800">
        <div class="max-w-6xl px-4 py-4 mx-auto lg:py-8 md:px-6">
            <!-- Navigation Header -->
            <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mb-8 pb-6 border-b border-gray-200 dark:border-gray-700">
                <a href="{{ route('koleksi', request()->query()) }}" class="inline-flex items-center text-sm font-semibold text-gray-500 hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-500 transition duration-200">
                    <svg class="w-4.5 h-4.5 mr-2" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Kembali ke Daftar Koleksi
                </a>
                <div class="flex items-center gap-3">
                    @if($prev)
                        <a href="{{ route('koleksi.show', array_merge(['uuid' => $prev->uuid], request()->query())) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600 dark:hover:bg-gray-700 transition duration-200">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path>
                            </svg>
                            Sebelumnya
                        </a>
                    @else
                        <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-400 bg-gray-50 border border-gray-200 rounded-lg dark:bg-gray-900/50 dark:text-gray-600 dark:border-gray-800 cursor-not-allowed">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path>
                            </svg>
                            Sebelumnya
                        </span>
                    @endif

                    @if($next)
                        <a href="{{ route('koleksi.show', array_merge(['uuid' => $next->uuid], request()->query())) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600 dark:hover:bg-gray-700 transition duration-200">
                            Selanjutnya
                            <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </a>
                    @else
                        <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-400 bg-gray-50 border border-gray-200 rounded-lg dark:bg-gray-900/50 dark:text-gray-600 dark:border-gray-800 cursor-not-allowed">
                            Selanjutnya
                            <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap -mx-4">
                <!-- Gambar Koleksi -->
                @php
                    $gambarKoleksi = !empty($koleksi->gambar) && is_array($koleksi->gambar) ? array_filter($koleksi->gambar) : [];
                    $firstGambar = !empty($gambarKoleksi) ? reset($gambarKoleksi) : 'default.jpg';
                @endphp
                <div class="w-full mb-8 md:w-1/2 md:mb-0" x-data="{ mainImage: '{{ \App\Support\Uploads::url($firstGambar) }}' }">
                    <div class="sticky top-[80px] z-10 overflow-hidden"> <!-- Atur top sesuai dengan tinggi navbar -->
                        <div class="relative mb-6 lg:mb-10 lg:h-2/4">
                            <img x-bind:src="mainImage" alt="" class="object-cover w-full lg:h-full">
                        </div>
                        <div class="flex-wrap hidden md:flex">
                            @if (!empty($gambarKoleksi))
                            @foreach ($gambarKoleksi as $gambar)
                            <div class="w-1/2 p-2 sm:w-1/4" x-on:click="mainImage='{{ \App\Support\Uploads::url($gambar) }}'">
                                <img src="{{ \App\Support\Uploads::url($gambar) }}" alt="{{ $koleksi->nama_koleksi }}" class="object-cover w-full lg:h-20 cursor-pointer hover:border hover:border-blue-500">
                            </div>
                            @endforeach
                            @else
                            <div class="w-1/2 p-2 sm:w-1/4">
                                <img src="{{ \App\Support\Uploads::url('default.jpg') }}" alt="Gambar Default" class="object-cover w-full lg:h-20">
                            </div>
                            @endif
                        </div>

                        <div class="px-6 pb-6 mt-6 border-t border-gray-300 dark:border-gray-400 ">

                        </div>


                    </div>
                </div>

                <!-- Detail Koleksi -->
                <div class="w-full px-4 md:w-1/2">
                    <div class="lg:pl-20">
                        <div class="mb-8">
                            <h2 class="max-w-xl mb-6 text-2xl font-bold dark:text-gray-400 md:text-4xl">
                                {!! Str::markdown($koleksi->nama_koleksi, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                            </h2>
                            <p class="inline-block mb-6 text-4xl font-bold text-gray-700 dark:text-gray-400">
                                <span>{{ $koleksi->ditemukan }}</span>
                            </p>
                            <p class="max-w-md text-gray-700 dark:text-gray-400">
                                {{ $koleksi->deskripsi_koleksi }}
                            </p>
                        </div>

                        <!-- Quantity -->
                        <div class="w-32 mb-8">
                        <label class="w-full pb-1 text-xl font-semibold text-gray-700 border-b border-blue-300 dark:border-gray-600 dark:text-gray-400">
                            Quantity
                        </label>
                        <div class="relative flex flex-row w-full h-10 mt-6 bg-transparent rounded-lg">
                            <input type="number" wire:model='quantity' readonly class="flex items-center w-full font-semibold text-center text-gray-700 placeholder-gray-700 bg-gray-300 outline-none dark:text-gray-400 dark:placeholder-gray-400 dark:bg-gray-900 focus:outline-none text-md hover:text-black" placeholder="1">
                        </div>
                    </div>


                        <!-- Buttons -->
                        @php
                            $audioMimeMap = ['mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'm4a' => 'audio/mp4'];
                            $videoMimeMap = ['mp4' => 'video/mp4', 'mov' => 'video/quicktime', 'avi' => 'video/x-msvideo'];
                            $audioMime = !empty($koleksi->audio) ? ($audioMimeMap[strtolower(pathinfo($koleksi->audio, PATHINFO_EXTENSION))] ?? null) : null;
                            $videoMime = !empty($koleksi->video) ? ($videoMimeMap[strtolower(pathinfo($koleksi->video, PATHINFO_EXTENSION))] ?? null) : null;
                        @endphp
                        <div class="flex flex-wrap items-center gap-3" x-data="{ showAudio: false, showVideo: false }">
                            @auth
                                @if(auth()->user()->hasRole('Pengunjung'))
                                    <button disabled class="w-auto py-2 bg-gray-400 rounded-md lg:w-2/5 dark:text-gray-200 text-gray-50 cursor-not-allowed">
                                        Pengunjung Tidak Dapat Meminjam
                                    </button>
                                @else
                                    <button wire:click='addToCart({{ $koleksi->id }})' class="w-auto py-2 bg-blue-500 rounded-md lg:w-2/5 dark:text-gray-200 text-gray-50 hover:bg-blue-600 dark:bg-blue-500 dark:hover:bg-blue-700">
                                        <span wire:loading.remove wire:target='addToCart({{ $koleksi->id }})'>Tambah ke Keranjang</span>
                                        <span wire:loading wire:target='addToCart({{ $koleksi->id }})'>Tambah...</span>
                                    </button>
                                @endif
                            @else
                                <button wire:click='addToCart({{ $koleksi->id }})' class="w-auto py-2 bg-blue-500 rounded-md lg:w-2/5 dark:text-gray-200 text-gray-50 hover:bg-blue-600 dark:bg-blue-500 dark:hover:bg-blue-700">
                                    <span wire:loading.remove wire:target='addToCart({{ $koleksi->id }})'>Tambah ke Keranjang</span>
                                    <span wire:loading wire:target='addToCart({{ $koleksi->id }})'>Tambah...</span>
                                </button>
                            @endauth
                            @if (!empty($koleksi->audio))
                            <button type="button" x-on:click="showAudio = !showAudio" class="w-auto py-2 bg-blue-500 rounded-md lg:w-2/5 dark:text-gray-200 text-gray-50 hover:bg-blue-600 dark:bg-blue-500 dark:hover:bg-blue-700">
                                <span x-text="showAudio ? 'Sembunyikan Audio' : 'Dengarkan Audio'"></span>
                            </button>
                            @endif
                            @if (!empty($koleksi->video))
                            <button type="button" x-on:click="showVideo = !showVideo" class="w-auto py-2 bg-blue-500 rounded-md lg:w-2/5 dark:text-gray-200 text-gray-50 hover:bg-blue-600 dark:bg-blue-500 dark:hover:bg-blue-700">
                                <span x-text="showVideo ? 'Sembunyikan Video' : 'Tonton Video'"></span>
                            </button>
                            @endif

                            @if (!empty($koleksi->audio))
                            <audio x-show="showAudio" x-cloak controls preload="none" class="w-full mt-2">
                                <source src="{{ \App\Support\Uploads::url($koleksi->audio) }}" @if($audioMime) type="{{ $audioMime }}" @endif>
                                Browser Anda tidak mendukung pemutaran audio.
                            </audio>
                            @endif

                            @if (!empty($koleksi->video))
                            <video x-show="showVideo" x-cloak controls preload="none" class="w-full mt-2 rounded-md">
                                <source src="{{ \App\Support\Uploads::url($koleksi->video) }}" @if($videoMime) type="{{ $videoMime }}" @endif>
                                Browser Anda tidak mendukung pemutaran video.
                            </video>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigation Footer -->
            <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mt-10 pt-6 border-t border-gray-200 dark:border-gray-700">
                <a href="{{ route('koleksi', request()->query()) }}" class="inline-flex items-center text-sm font-semibold text-gray-500 hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-500 transition duration-200">
                    <svg class="w-4.5 h-4.5 mr-2" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Kembali ke Daftar Koleksi
                </a>
                <div class="flex items-center gap-3">
                    @if($prev)
                        <a href="{{ route('koleksi.show', array_merge(['uuid' => $prev->uuid], request()->query())) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600 dark:hover:bg-gray-700 transition duration-200">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path>
                            </svg>
                            Sebelumnya
                        </a>
                    @else
                        <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-400 bg-gray-50 border border-gray-200 rounded-lg dark:bg-gray-900/50 dark:text-gray-600 dark:border-gray-800 cursor-not-allowed">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path>
                            </svg>
                            Sebelumnya
                        </span>
                    @endif

                    @if($next)
                        <a href="{{ route('koleksi.show', array_merge(['uuid' => $next->uuid], request()->query())) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600 dark:hover:bg-gray-700 transition duration-200">
                            Selanjutnya
                            <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </a>
                    @else
                        <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-400 bg-gray-50 border border-gray-200 rounded-lg dark:bg-gray-900/50 dark:text-gray-600 dark:border-gray-800 cursor-not-allowed">
                            Selanjutnya
                            <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>