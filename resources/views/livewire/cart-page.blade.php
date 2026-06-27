<div class="w-full max-w-[85rem] py-10 px-4 sm:px-6 lg:px-8 mx-auto">
    <div class="container mx-auto px-4">
        <h1 class="text-xl font-semibold mb-4 border-b pb-4">Keranjang Peminjaman</h1>
        <div class="flex flex-col md:flex-row gap-6">
            <!-- Tabel Keranjang -->
            <div class="md:w-3/4">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <table class="w-full border-collapse">
                        <thead>
                            <tr class="border-b">
                                <th class="text-center font-semibold py-3">Nama Barang</th>
                                <th class="text-center font-semibold py-3">Jumlah</th>
                                <th class="text-center font-semibold py-3">Hapus</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cart_items as $item)
                            <tr wire:key="{{ $item['koleksi_id'] }}" class="border-b">
                                <td class="py-4">
                                    <div class="flex flex-col items-center">
                                        @if (!empty($item['gambar']))
                                        <img class="h-16 w-16 mb-2" src="{{ url('storage', $item['gambar']) }}" alt="{{ $item['nama_koleksi'] }}">
                                        @else
                                        <img class="h-16 w-16 mb-2" src="{{ url('storage/default.jpg') }}" alt="Default Image">
                                        @endif
                                        <span class="font-semibold text-center">{{ $item['nama_koleksi'] }}</span>
                                    </div>
                                </td>
                                <td class="py-4 text-center">
                                    <input 
                                        type="number" 
                                        value="{{ $item['jumlah'] }}" 
                                        class="text-center w-16 border rounded-md py-2 bg-gray-200 text-gray-600 cursor-not-allowed" 
                                        disabled
                                    >
                                </td>
                                <td class="text-center">
                                    <button wire:click="removeItem({{ $item['koleksi_id'] }})" class="bg-slate-300 border-2 border-slate-400 rounded-lg px-3 py-1 hover:bg-red-500 hover:text-white hover:border-red-700">
                                        <span wire:loading.remove wire:target="removeItem({{ $item['koleksi_id'] }})">Hapus</span>
                                        <span wire:loading wire:target="removeItem({{ $item['koleksi_id'] }})">Menghapus...</span>
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center py-6 text-xl font-semibold text-slate-500">Tidak ada koleksi di keranjang</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Ringkasan Keranjang -->
            <div class="md:w-1/4">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-lg font-semibold mb-4 text-center">Ringkasan Keranjang</h2>
                    <hr class="my-2">
                    <div class="flex justify-between mb-2">
                        <span class="font-semibold">Total</span>
                        <span class="font-semibold">{{ $grand_total }}</span>
                    </div>
                    @if (!empty($cart_items))
                        @auth
                            @if(auth()->user()->hasAnyRole(['Peminjam', 'Administrator']))
                                <a href="{{ route('checkout') }}" class="bg-blue-500 block text-center text-white py-2 px-4 rounded-lg mt-4 w-full hover:bg-blue-600">Checkout</a>
                            @else
                                <button class="bg-gray-400 block text-center text-white py-2 px-4 rounded-lg mt-4 w-full cursor-not-allowed" disabled>Anda tidak memiliki akses untuk melakukan peminjaman</button>
                            @endif
                        @else
                            <a href="{{ route('checkout') }}" class="bg-blue-500 block text-center text-white py-2 px-4 rounded-lg mt-4 w-full hover:bg-blue-600">Checkout</a>
                        @endauth
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
