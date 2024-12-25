<div class="w-full max-w-[85rem] py-10 px-4 sm:px-6 lg:px-8 mx-auto">
    <h1 class="text-2xl font-bold text-gray-800 dark:text-white mb-4">Checkout</h1>
    <form wire:submit.prevent='placeOrder'> <!-- Pastikan untuk men-trigger Livewire -->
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
                                <input class="w-full rounded-lg border py-2 px-3 dark:bg-gray-700 dark:text-white dark:border-none" id="nomor_peminjaman" type="text" value="{{ $nomorPeminjaman }}" readonly>
                            </div>
                        </div>

                        <div class="text-lg font-semibold mb-4">Rencana Tanggal Peminjaman</div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 dark:text-white mb-1" for="tanggal_mulai">Tanggal Mulai</label>
                                <input type="date" id="tanggal_mulai" wire:model="tanggalMulai" class="w-full rounded-lg border py-2 px-3 dark:bg-gray-700 dark:text-white dark:border-none">
                            </div>
                            <div>
                                <label class="block text-gray-700 dark:text-white mb-1" for="tanggal_selesai">Tanggal Selesai</label>
                                <input type="date" id="tanggal_selesai" wire:model="tanggalSelesai" class="w-full rounded-lg border py-2 px-3 dark:bg-gray-700 dark:text-white dark:border-none">
                            </div>
                        </div>

                        <!-- Input untuk mengupload Gambar KTP -->
                        <div class="mt-6">
                            <label class="block text-gray-700 dark:text-white mb-1" for="ktp">Gambar KTP</label>
                            <input type="file" id="ktp" wire:model="ktp" class="w-full rounded-lg border py-2 px-3 dark:bg-gray-700 dark:text-white dark:border-none">
                            <span wire:loading wire:target="ktp" class="text-blue-500">Uploading...</span>
                            @error('ktp') <span class="text-red-500">{{ $message }}</span> @enderror

                        </div>

                        <!-- Input untuk mengupload Surat -->
                        <div class="mt-6">
                            <label class="block text-gray-700 dark:text-white mb-1" for="surat">
                                Surat (.pdf)
                            </label>
                            <input type="file" id="surat" wire:model="surat" class="w-full rounded-lg border py-2 px-3 dark:bg-gray-700 dark:text-white dark:border-none">
                            <span wire:loading wire:target="surat" class="text-blue-500">Uploading...</span>
                            @error('surat') <span class="text-red-500">{{ $message }}</span> @enderror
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
                        <span>{{ $grand_total }}</span> <!-- Pastikan $grand_total didefinisikan dan diperbarui -->
                    </div>
                </div>
                <button type="submit" class="bg-green-500 mt-4 w-full p-3 rounded-lg text-lg text-white hover:bg-green-600">
                    Pinjam Koleksi
                </button>
                <div class="bg-white mt-4 rounded-xl shadow p-4 sm:p-7 dark:bg-slate-900">
                    <div class="text-xl font-bold underline text-gray-700 dark:text-white mb-2">RINGKASAN KERANJANG</div>
                    <ul class="divide-y divide-gray-200 dark:divide-gray-700" role="list">
                        @foreach ($cart_items as $ci)
                        <li class="py-3 sm:py-4" wire:key="{{ $ci['koleksi_id'] }}">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <img alt="{{ $ci['nama_koleksi'] }}" class="w-12 h-12 rounded-full" src="{{ url('storage', $ci['gambar']) }}">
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