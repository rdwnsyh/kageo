<div class="w-full max-w-[85rem] py-10 px-4 sm:px-6 lg:px-8 mx-auto">
    <div class="container mx-auto px-4">
        <h1 class="text-2xl font-semibold mb-4">Keranjang Peminjaman</h1>
        <div class="flex flex-col md:flex-row gap-4">
            <div class="md:w-3/4">
                <div class="bg-white overflow-x-auto rounded-lg shadow-md p-6 mb-4">
                    <table class="w-full">
                        <thead>
                            <tr>
                                <th class="text-center font-semibold">Nama Barang</th>
                                <th class="text-left font-semibold">Jumlah</th>
                                <th class="text-left font-semibold">Hapus</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cart_items as $item)
                            <tr wire:key="{{ $item['koleksi_id'] }}">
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
                                <td class="py-4">
                                    <div class="flex items-center">
                                        <button wire:click="decreaseQty({{ $item['koleksi_id'] }})" class="border rounded-md py-2 px-4 mr-2">-</button>
                                        <span class="text-center w-8">{{ $item['jumlah'] }}</span>
                                        <button wire:click="increaseQty({{ $item['koleksi_id'] }})" class="border rounded-md py-2 px-4 ml-2">+</button>
                                    </div>
                                </td>
                                <td>
                                    <button wire:click="removeItem({{ $item['koleksi_id'] }})" class="bg-slate-300 border-2 border-slate-400 rounded-lg px-3 py-1 hover:bg-red-500 hover:text-white hover:border-red-700">
                                        <span wire:loading.remove wire:target="removeItem({{ $item['koleksi_id'] }})">Hapus</span>
                                        <span wire:loading wire:target="removeItem({{ $item['koleksi_id'] }})">Menghapus...</span>
                                    </button>
                                </td>
                            </tr>
                            <!-- More product rows -->
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-4xl font-semibold text-slate-500">Tidak ada koleksi di keranjang</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="md:w-1/4">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-lg font-semibold mb-4">Jumlah Barang</h2>
                    <hr class="my-2">
                    <div class="flex justify-between mb-2">
                        <span class="font-semibold">Total</span>
                        <span class="font-semibold">{{ $grand_total }}</span>
                    </div>
                    @if (!empty($cart_items))
                    <a href="/checkout" class="bg-blue-500 block text-center text-white py-2 px-4 rounded-lg mt-4 w-full">Checkout</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>