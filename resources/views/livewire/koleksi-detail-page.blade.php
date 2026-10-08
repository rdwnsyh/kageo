<div class="w-full max-w-[85rem] py-10 px-4 sm:px-6 lg:px-8 mx-auto">
    <section class="overflow-hidden bg-white pb-11 font-poppins dark:bg-gray-800">
        <div class="max-w-6xl px-4 pt-4 pb-4 mx-auto lg:pb-8 md:px-6">
            <!-- Navigation Header -->
            <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mb-8 pb-6 border-b border-gray-200 dark:border-gray-700">
                <a href="{{ route('koleksi', request()->query()) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600 dark:hover:bg-gray-700 transition duration-200">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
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
                    $gambarKoleksi = !empty($koleksi->gambar) && is_array($koleksi->gambar) ? array_values(array_filter($koleksi->gambar)) : [];
                    $gambarUrls = array_map(fn ($gambar) => \App\Support\Uploads::url($gambar), $gambarKoleksi ?: ['default.jpg']);
                @endphp
                <div class="w-full mb-8 md:w-1/2 md:mb-0"
                     x-data="{
                        images: @js($gambarUrls),
                        index: 0,
                        lightbox: false,
                        prev() { this.index = (this.index - 1 + this.images.length) % this.images.length },
                        next() { this.index = (this.index + 1) % this.images.length },
                     }"
                     x-on:keydown.escape.window="lightbox = false"
                     x-on:keydown.arrow-left.window="lightbox && prev()"
                     x-on:keydown.arrow-right.window="lightbox && next()">
                    <div class="sticky top-[80px] z-10 overflow-hidden"> <!-- Atur top sesuai dengan tinggi navbar -->
                        <div class="relative mb-6 lg:mb-10 lg:h-2/4">
                            <img x-bind:src="images[index]" alt="{{ $koleksi->nama_koleksi }}" x-on:click="lightbox = true" class="object-cover w-full lg:h-full cursor-zoom-in">
                        </div>
                        <div class="flex-wrap hidden md:flex">
                            @foreach ($gambarUrls as $i => $url)
                            <div class="w-1/2 p-2 sm:w-1/4" x-on:click="index = {{ $i }}">
                                <img src="{{ $url }}" alt="{{ $koleksi->nama_koleksi }}" class="object-cover w-full lg:h-20 cursor-pointer hover:border hover:border-blue-500" x-bind:class="index === {{ $i }} && 'border border-blue-500'">
                            </div>
                            @endforeach
                        </div>

                        <div class="px-6 pb-6 mt-6 border-t border-gray-300 dark:border-gray-400 ">

                        </div>


                    </div>

                    <!-- Lightbox Modal -->
                    <template x-teleport="body">
                        <div x-show="lightbox" x-cloak x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                             x-on:click.self="lightbox = false"
                             class="fixed inset-0 z-50 flex items-center justify-center p-4"
                             style="position: fixed; inset: 0; z-index: 99999; background-color: rgba(0, 0, 0, 0.85); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center;"
                             role="dialog" aria-modal="true">
                            <button type="button" x-on:click="lightbox = false"
                                    class="absolute top-4 right-4 p-2.5 text-white hover:text-gray-200 transition rounded-full cursor-pointer"
                                    style="position: absolute; top: 1.25rem; right: 1.25rem; z-index: 100000; background: rgba(0, 0, 0, 0.6); color: #fff; border-radius: 9999px; padding: 0.6rem; border: 1px solid rgba(255, 255, 255, 0.2);"
                                    aria-label="Tutup">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>

                            <template x-if="images.length > 1">
                                <button type="button" x-on:click="prev()"
                                        class="absolute left-3 sm:left-6 p-2.5 text-white hover:text-gray-200 transition rounded-full cursor-pointer"
                                        style="position: absolute; left: 1rem; z-index: 100000; background: rgba(0, 0, 0, 0.6); color: #fff; border-radius: 9999px; padding: 0.6rem; border: 1px solid rgba(255, 255, 255, 0.2);"
                                        aria-label="Sebelumnya">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path>
                                    </svg>
                                </button>
                            </template>

                            <img x-bind:src="images[index]" alt="{{ $koleksi->nama_koleksi }}" draggable="false" x-on:contextmenu.prevent
                                 class="object-contain select-none rounded-lg shadow-2xl"
                                 style="max-height: 85vh; max-width: 85vw; object-fit: contain; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7);">

                            <template x-if="images.length > 1">
                                <button type="button" x-on:click="next()"
                                        class="absolute right-3 sm:right-6 p-2.5 text-white hover:text-gray-200 transition rounded-full cursor-pointer"
                                        style="position: absolute; right: 1rem; z-index: 100000; background: rgba(0, 0, 0, 0.6); color: #fff; border-radius: 9999px; padding: 0.6rem; border: 1px solid rgba(255, 255, 255, 0.2);"
                                        aria-label="Selanjutnya">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path>
                                    </svg>
                                </button>
                            </template>

                            <template x-if="images.length > 1">
                                <div class="absolute bottom-4 left-1/2 -translate-x-1/2 text-sm text-white px-3 py-1 rounded-full font-medium"
                                     style="position: absolute; bottom: 1.25rem; left: 50%; transform: translateX(-50%); background: rgba(0, 0, 0, 0.6); color: #fff; border-radius: 9999px; padding: 0.25rem 0.75rem; border: 1px solid rgba(255, 255, 255, 0.2);"
                                     x-text="(index + 1) + ' / ' + images.length"></div>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- Detail Koleksi -->
                <div class="w-full px-4 md:w-1/2">
                    <div class="lg:pl-20">
                        <div class="mb-8">
                            <h2 class="max-w-xl mb-6 text-2xl font-bold dark:text-gray-400 md:text-4xl">
                                {!! Str::markdown($koleksi->nama_koleksi, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                            </h2>
                        </div>

                        <!-- Informasi Koleksi -->
                        @php
                            $lokasiTemuan = collect($koleksi->ditemukan === 'Luar Negeri'
                                ? [$koleksi->kota, $koleksi->propinsi, $koleksi->pulau]
                                : [$koleksi->kota, $koleksi->propinsi, $koleksi->ditemukan === 'Dalam Negeri' ? 'Indonesia' : null])->filter()->unique()->implode(', ');
                            $infoKoleksi = [
                                'Kelompok Koleksi' => $koleksi->kelompokKoleksi?->name,
                                'Nomor Inventaris' => $koleksi->no_inventaris,
                                'Lokasi Temuan' => $lokasiTemuan,
                            ];
                        @endphp
                        <dl class="mb-8 divide-y divide-gray-200 border-y border-gray-200 dark:divide-gray-700 dark:border-gray-700">
                            @foreach ($infoKoleksi as $label => $value)
                                <div class="grid grid-cols-3 gap-4 py-3">
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                                    <dd class="col-span-2 text-sm text-gray-800 dark:text-gray-300">{{ filled($value) ? $value : '-' }}</dd>
                                </div>
                            @endforeach
                        </dl>

                        <!-- Buttons -->
                        @php
                            $audioMimeMap = ['mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'm4a' => 'audio/mp4'];
                            $videoMimeMap = ['mp4' => 'video/mp4', 'mov' => 'video/quicktime', 'avi' => 'video/x-msvideo'];
                            $audioMime = !empty($koleksi->audio) ? ($audioMimeMap[strtolower(pathinfo($koleksi->audio, PATHINFO_EXTENSION))] ?? null) : null;
                            $videoMime = !empty($koleksi->video) ? ($videoMimeMap[strtolower(pathinfo($koleksi->video, PATHINFO_EXTENSION))] ?? null) : null;
                        @endphp
                        <div class="space-y-4" x-data="{ media: null }">
                            @if (!empty($koleksi->audio) || !empty($koleksi->video))
                            <div>
                                <p class="mb-2 text-sm font-medium text-gray-500 dark:text-gray-400">Media Koleksi</p>
                                <div class="flex flex-wrap gap-2">
                                    @if (!empty($koleksi->audio))
                                    <button type="button" x-on:click="media = media === 'audio' ? null : 'audio'" :class="media === 'audio' ? 'bg-blue-50 border-blue-300 text-blue-700' : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50'" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium border rounded-md dark:bg-gray-800 dark:border-gray-600 dark:text-gray-200">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 0 1 0 12.728M16.463 8.288a5.25 5.25 0 0 1 0 7.424M6.75 8.25l4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z" />
                                        </svg>
                                        <span x-text="media === 'audio' ? 'Sembunyikan Audio' : 'Dengarkan Audio'"></span>
                                    </button>
                                    @endif
                                    @if (!empty($koleksi->video))
                                    <button type="button" x-on:click="media = media === 'video' ? null : 'video'" :class="media === 'video' ? 'bg-blue-50 border-blue-300 text-blue-700' : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50'" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium border rounded-md dark:bg-gray-800 dark:border-gray-600 dark:text-gray-200">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z" />
                                        </svg>
                                        <span x-text="media === 'video' ? 'Sembunyikan Video' : 'Tonton Video'"></span>
                                    </button>
                                    @endif
                                </div>

                                @if (!empty($koleksi->audio))
                                <audio x-show="media === 'audio'" x-effect="if (media !== 'audio') $el.pause()" x-cloak controls preload="none" class="w-full mt-3">
                                    <source src="{{ \App\Support\Uploads::url($koleksi->audio) }}" @if($audioMime) type="{{ $audioMime }}" @endif>
                                    Browser Anda tidak mendukung pemutaran audio.
                                </audio>
                                @endif

                                @if (!empty($koleksi->video))
                                <video x-show="media === 'video'" x-effect="if (media !== 'video') $el.pause()" x-cloak controls preload="none" class="w-full mt-3 rounded-md">
                                    <source src="{{ \App\Support\Uploads::url($koleksi->video) }}" @if($videoMime) type="{{ $videoMime }}" @endif>
                                    Browser Anda tidak mendukung pemutaran video.
                                </video>
                                @endif
                            </div>
                            @endif
                        </div>

                        <!-- Deskripsi -->
                        <div class="mt-8">
                            <h3 class="mb-2 text-xl font-bold text-gray-800 dark:text-gray-300">Deskripsi</h3>
                            @if (filled($koleksi->deskripsi_koleksi))
                                <p class="max-w-md text-gray-700 dark:text-gray-400">
                                    {{ $koleksi->deskripsi_koleksi }}
                                </p>
                            @else
                                <p class="max-w-md italic text-gray-400 dark:text-gray-500">Belum ada deskripsi</p>
                            @endif
                        </div>

                        <!-- Tombol Pinjam -->
                        @auth
                        <div class="mt-8">
                            @if(auth()->user()->hasRole('Pengunjung'))
                                <button disabled class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-gray-400 rounded-md text-gray-50 cursor-not-allowed">
                                    Pengunjung Tidak Dapat Meminjam
                                </button>
                            @else
                                <button wire:click='addToCart({{ $koleksi->id }})' class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-blue-600 rounded-md font-semibold text-white shadow-sm hover:bg-blue-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                    <span wire:loading.remove wire:target='addToCart({{ $koleksi->id }})'>Pinjam Koleksi</span>
                                    <span wire:loading wire:target='addToCart({{ $koleksi->id }})'>Memproses...</span>
                                </button>
                            @endif
                        </div>
                        @endauth
                    </div>
                </div>
            </div>

            <!-- Navigation Footer -->
            <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mt-10 pt-6 border-t border-gray-200 dark:border-gray-700">
                <a href="{{ route('koleksi', request()->query()) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600 dark:hover:bg-gray-700 transition duration-200">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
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