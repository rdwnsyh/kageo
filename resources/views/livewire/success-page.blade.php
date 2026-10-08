<section class="flex items-center font-poppins dark:bg-gray-800 ">
    <div class="justify-center flex-1 max-w-6xl px-4 py-4 mx-auto bg-white border rounded-md dark:border-gray-900 dark:bg-gray-900 md:py-10 md:px-10 mx-auto">
        <div>
            <h1 class="px-4 mb-8 text-2xl font-semibold tracking-wide text-gray-700 dark:text-gray-300 ">
                Terimakasih. Peminjaman koleksi anda sudah kami terima. </h1>
            <div class="flex border-b border-gray-200 dark:border-gray-700  items-stretch justify-start w-full h-full px-4 mb-8 md:flex-row xl:flex-col md:space-x-6 lg:space-x-8 xl:space-x-0">
                <div class="flex items-start justify-start flex-shrink-0">
                    <div class="flex items-center justify-center w-full pb-6 space-x-4 md:justify-start">
                        <div class="flex flex-col items-start justify-start space-y-2">
                            <p class="text-lg font-semibold leading-4 text-left text-gray-800 dark:text-gray-400">
                                {{ $loan->user->name }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center pb-4 mb-10 border-b border-gray-200 dark:border-gray-700">
                <div class="w-full px-4 mb-4 md:w-1/4">
                    <p class="mb-2 text-sm leading-5 text-gray-600 dark:text-gray-400 ">
                        Order Number: </p>
                    <p class="text-base font-semibold leading-4 text-gray-800 dark:text-gray-400">
                        {{ $loan->number }}
                    </p>
                </div>
                <div class="w-full px-4 mb-4 md:w-1/4">
                    <p class="mb-2 text-sm leading-5 text-gray-600 dark:text-gray-400 ">
                        Tanggal Peminjaman: </p>
                    <p class="text-base font-semibold leading-4 text-gray-800 dark:text-gray-400">
                        {{ $loan->loan_date }}
                    </p>
                </div>
                <div class="w-full px-4 mb-4 md:w-1/4">
                    <p class="mb-2 text-sm font-medium leading-5 text-gray-800 dark:text-gray-400 ">
                        Tanggal Mulai: </p>
                    <p class="text-base font-semibold leading-4 text-blue-600 dark:text-gray-400">
                        {{ $loan->start_date }}
                    </p>
                </div>
                <div class="w-full px-4 mb-4 md:w-1/4">
                    <p class="mb-2 text-sm leading-5 text-gray-600 dark:text-gray-400 ">
                        Tanggal Selesai: </p>
                    <p class="text-base font-semibold leading-4 text-gray-800 dark:text-gray-400 ">
                        {{ $loan->end_date }}
                    </p>
                </div>
            </div>
            <div class="flex items-center justify-start gap-4 px-4 mt-6 ">
                <a href="{{ route('koleksi') }}" class="w-full text-center px-4 py-2 text-blue-500 border border-blue-500 rounded-md md:w-auto hover:text-white hover:bg-blue-600 dark:border-gray-700 dark:hover:bg-gray-700 dark:text-gray-300">
                    Kembali ke Koleksi
                </a>
                <a href="{{ route('my-loans') }}" class="w-full text-center px-4 py-2 bg-blue-500 rounded-md text-gray-50 md:w-auto dark:text-gray-300 hover:bg-blue-600 dark:hover:bg-gray-700 dark:bg-gray-800">
                    Lihat Riwayat Peminjaman
                </a>
            </div>
        </div>
    </div>
</section>