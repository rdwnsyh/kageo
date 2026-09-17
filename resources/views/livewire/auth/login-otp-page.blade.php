<div class="w-full h-screen bg-cover py-10 px-4 sm:px-6 lg:px-8 mx-auto relative" style="background-image: url('{{ asset('images/full_bg.webp') }}')">
    <div class="flex h-full items-center">
        <main class="w-full max-w-md mx-auto p-6">
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <div class="p-4 sm:p-7">
                    <div class="text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                            <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect width="20" height="16" x="2" y="4" rx="2" />
                                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                            </svg>
                        </div>
                        <h1 class="block text-2xl font-bold text-gray-800 dark:text-white">Verifikasi Login</h1>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                            Masukkan kode OTP 6 digit yang kami kirim ke
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $maskedEmail }}</span>.
                            Kode berlaku {{ $ttlMinutes }} menit.
                        </p>
                    </div>

                    @if (session('success'))
                    <div class="mt-4 bg-green-500 text-sm text-white rounded-lg p-4" role="alert">
                        {{ session('success') }}
                    </div>
                    @endif

                    <form wire:submit.prevent="verify" class="mt-6">
                        <div class="grid gap-y-4">
                            <div>
                                <label for="code" class="block text-sm mb-2 dark:text-white">Kode OTP</label>
                                <input
                                    type="text"
                                    id="code"
                                    wire:model="code"
                                    inputmode="numeric"
                                    autocomplete="one-time-code"
                                    pattern="[0-9]*"
                                    maxlength="6"
                                    autofocus
                                    placeholder="••••••"
                                    class="py-3 px-4 block w-full border border-gray-200 rounded-lg text-center text-2xl font-semibold tracking-[0.5em] focus:border-blue-500 focus:ring-blue-500 dark:bg-slate-900 dark:border-gray-700 dark:text-gray-200 dark:focus:ring-gray-600 @error('code') border-red-500 @enderror"
                                    aria-describedby="code-error">
                                @error('code')
                                <p class="text-xs text-red-600 mt-2" id="code-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" wire:loading.attr="disabled" wire:target="verify" class="w-full py-3 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 disabled:pointer-events-none">
                                <span wire:loading.remove wire:target="verify">Verifikasi &amp; Masuk</span>
                                <span wire:loading wire:target="verify">Memverifikasi...</span>
                            </button>
                        </div>
                    </form>

                    {{-- Kirim ulang dengan hitung mundur; server tetap memeriksa jeda di resend(). --}}
                    <div
                        class="mt-4 text-center text-sm text-gray-600 dark:text-gray-400"
                        wire:key="resend-{{ $resendIn }}"
                        x-data="{ left: {{ $resendIn }} }"
                        x-init="if (left > 0) { const t = setInterval(() => { if (--left <= 0) clearInterval(t) }, 1000) }">
                        Tidak menerima kode?
                        <button type="button" x-show="left <= 0" wire:click="resend" wire:loading.attr="disabled" wire:target="resend" class="font-medium text-blue-600 hover:underline disabled:opacity-50">
                            Kirim ulang kode
                        </button>
                        <span x-show="left > 0" style="display: none">Kirim ulang dalam <span x-text="left"></span> detik</span>
                    </div>

                    <div class="mt-3 text-center">
                        <button type="button" wire:click="cancel" class="text-sm text-gray-500 hover:text-gray-700 hover:underline dark:text-gray-400 dark:hover:text-gray-200">
                            Batal &amp; kembali ke halaman login
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
