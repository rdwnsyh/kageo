<div class="w-full max-w-[85rem] py-10 px-4 sm:px-6 lg:px-8 mx-auto">
    <h1 class="text-2xl font-bold text-gray-800 dark:text-white mb-4">Checkout</h1>

    <!-- Flash Messages -->
    @if (session()->has('success'))
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4" role="alert">
        <span class="block sm:inline">{{ session('success') }}</span>
    </div>
    @endif

    @if (session()->has('error'))
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4" role="alert">
        <span class="block sm:inline">{{ session('error') }}</span>
    </div>
    @endif

    <form wire:submit.prevent='placeOrder'>
        <div class="grid grid-cols-12 gap-4">
            <div class="md:col-span-12 lg:col-span-8 col-span-12">
                <!-- Card -->
                <div class="bg-white rounded-xl shadow p-4 sm:p-7 dark:bg-slate-900">
                    <!-- Detail Peminjaman -->
                    <div class="mb-6">
                        <h2 class="text-xl font-bold underline text-gray-700 dark:text-white mb-2">Detail Peminjaman</h2>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 dark:text-white mb-1" for="nomor_peminjaman">Nomor Peminjaman</label>
                                <input class="w-full rounded-lg border py-2 px-3 dark:bg-gray-700 dark:text-white dark:border-none bg-gray-50" id="nomor_peminjaman" type="text" value="{{ $nomorPeminjaman }}" readonly>
                                <p class="text-sm text-gray-500 mt-1">Nomor peminjaman akan otomatis dibuat</p>
                            </div>
                            <div>
                                <label class="block text-gray-700 dark:text-white mb-1" for="tanggal_peminjaman">Tanggal Peminjaman</label>
                                <input class="w-full rounded-lg border py-2 px-3 dark:bg-gray-700 dark:text-white dark:border-none bg-gray-50" id="tanggal_peminjaman" type="date" value="{{ $tanggalPeminjaman }}" readonly>
                            </div>
                        </div>

                        <div class="text-lg font-semibold mb-4 mt-6">Rencana Tanggal Peminjaman</div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 dark:text-white mb-1" for="tanggal_mulai">Tanggal Mulai <span class="text-red-500">*</span></label>
                                <input type="date" id="tanggal_mulai" wire:model.live="tanggalMulai" class="w-full rounded-lg border py-2 px-3 dark:bg-gray-700 dark:text-white dark:border-none @error('tanggalMulai') border-red-500 @enderror" min="{{ date('Y-m-d') }}">
                                @error('tanggalMulai') <span class="text-red-500 text-sm block mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-gray-700 dark:text-white mb-1" for="tanggal_selesai">Tanggal Selesai <span class="text-red-500">*</span></label>
                                <input type="date" id="tanggal_selesai" wire:model.live="tanggalSelesai" class="w-full rounded-lg border py-2 px-3 dark:bg-gray-700 dark:text-white dark:border-none @error('tanggalSelesai') border-red-500 @enderror" min="{{ $tanggalMulai ? date('Y-m-d', strtotime($tanggalMulai . ' +1 day')) : date('Y-m-d', strtotime('+1 day')) }}">
                                @error('tanggalSelesai') <span class="text-red-500 text-sm block mt-1">{{ $message }}</span> @enderror
                                <p class="text-xs text-gray-500 mt-1">Otomatis terisi 7 hari setelah tanggal mulai (dapat disesuaikan & > tanggal mulai)</p>
                            </div>
                        </div>

                        <!-- Lokasi Peminjaman -->
                        <div class="mt-6">
                            <label class="block text-gray-700 dark:text-white mb-1" for="lokasi_peminjaman">
                                Lokasi Peminjaman <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="lokasi_peminjaman" wire:model.blur="lokasiPeminjaman" maxlength="255" placeholder="Contoh: Laboratorium Geologi ITB, Bandung" class="w-full rounded-lg border py-2 px-3 dark:bg-gray-700 dark:text-white dark:border-none @error('lokasiPeminjaman') border-red-500 @enderror">
                            <p class="text-sm text-gray-500 mt-1">Tempat koleksi akan digunakan selama masa peminjaman</p>
                            @error('lokasiPeminjaman') <span class="text-red-500 text-sm block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <!-- Input untuk mengupload Gambar KTP -->
                        <div class="mt-6">
                            <label class="block text-gray-700 dark:text-white mb-1" for="ktp">
                                Gambar KTP <span class="text-red-500">*</span>
                            </label>
                            <input type="file" id="ktp" wire:model.live="ktp" accept="image/jpeg,image/png,image/jpg,image/webp" class="w-full rounded-lg border py-2 px-3 dark:bg-gray-700 dark:text-white dark:border-none @error('ktp') border-red-500 @enderror">
                            <p class="text-sm text-gray-500 mt-1">Format: JPEG, PNG, JPG, WEBP. Maksimal 2MB</p>
                            <span wire:loading wire:target="ktp" class="text-blue-500 text-sm">
                                <i class="fas fa-spinner fa-spin"></i> Uploading...
                            </span>
                            @error('ktp') <span class="text-red-500 text-sm block mt-1">{{ $message }}</span> @enderror

                            <!-- Preview KTP -->
                            @if($ktp && !$errors->has('ktp'))
                            <div class="mt-3 p-3 border border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50 dark:bg-gray-800/50 max-w-xs">
                                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-2">Preview KTP:</p>
                                @if(method_exists($ktp, 'isPreviewable') && $ktp->isPreviewable())
                                    <div class="bg-white dark:bg-gray-900 p-1 rounded border dark:border-gray-700 overflow-hidden">
                                        <img src="{{ $ktp->temporaryUrl() }}" alt="Preview KTP" class="w-full max-h-40 object-contain rounded">
                                    </div>
                                @endif
                                @if(method_exists($ktp, 'getClientOriginalName'))
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">{{ $ktp->getClientOriginalName() }}</p>
                                @endif
                            </div>
                            @endif
                        </div>

                        <!-- Input untuk mengupload Surat -->
                        <div class="mt-6">
                            <label class="block text-gray-700 dark:text-white mb-1" for="surat">
                                Surat Permohonan <span class="text-red-500">*</span>
                            </label>
                            <input type="file" id="surat" wire:model.live="surat" accept=".pdf,application/pdf" class="w-full rounded-lg border py-2 px-3 dark:bg-gray-700 dark:text-white dark:border-none @error('surat') border-red-500 @enderror">
                            <p class="text-sm text-gray-500 mt-1">Format: PDF. Maksimal 2MB</p>
                            <span wire:loading wire:target="surat" class="text-blue-500 text-sm">
                                <i class="fas fa-spinner fa-spin"></i> Uploading...
                            </span>
                            @error('surat') <span class="text-red-500 text-sm block mt-1">{{ $message }}</span> @enderror

                            <!-- Preview Surat -->
                            @if($surat && !$errors->has('surat'))
                            <div class="mt-3 p-3 border border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50 dark:bg-gray-800/50 max-w-xs">
                                <p class="text-sm text-green-600 dark:text-green-400 font-medium">
                                    <i class="fas fa-file-pdf mr-1"></i> {{ $surat->getClientOriginalName() }}
                                </p>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
                <!-- End Card -->
            </div>

            <div class="md:col-span-12 lg:col-span-4 col-span-12">
                <div class="bg-white rounded-xl shadow p-4 sm:p-7 dark:bg-slate-900">
                    <div class="text-xl font-bold underline text-gray-700 dark:text-white mb-2">JUMLAH KOLEKSI</div>
                    <hr class="bg-slate-400 my-4 h-1 rounded">
                    <div class="flex justify-between mb-2 font-bold">
                        <span>Total Barang</span>
                        <span>{{ $grand_total }}</span>
                    </div>
                </div>

                <button type="submit" class="bg-green-500 mt-4 w-full p-3 rounded-lg text-lg text-white hover:bg-green-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors" wire:loading.attr="disabled">
                    <span wire:loading.remove>Pinjam Koleksi</span>
                    <span wire:loading>
                        <i class="fas fa-spinner fa-spin"></i> Memproses...
                    </span>
                </button>

                <div class="bg-white mt-4 rounded-xl shadow p-4 sm:p-7 dark:bg-slate-900">
                    <div class="text-xl font-bold underline text-gray-700 dark:text-white mb-2">RINGKASAN KERANJANG</div>
                    <ul class="divide-y divide-gray-200 dark:divide-gray-700" role="list">
                        @foreach ($cart_items as $ci)
                        <li class="py-3 sm:py-4" wire:key="{{ $ci['koleksi_id'] }}">
                             <div class="flex items-center">
                                 <div class="flex-shrink-0">
                                     @php
                                         $gambarCi = !empty($ci['gambar']) ? str_replace('storage/', '', $ci['gambar']) : 'default.jpg';
                                     @endphp
                                     <img alt="{{ $ci['nama_koleksi'] }}" class="w-12 h-12 rounded-full object-cover" src="{{ url('storage', $gambarCi) }}">
                                 </div>
                                 <div class="flex-1 min-w-0 ms-4">
                                     <p class="text-sm font-medium text-gray-900 truncate dark:text-white">{{ $ci['nama_koleksi'] }}</p>
                                     <p class="text-sm text-gray-500 truncate dark:text-gray-400">Quantity: {{ $ci['jumlah'] }}</p>
                                 </div>
                             </div>
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </form>
</div>