<div class="w-full h-screen bg-cover py-10 px-4 sm:px-6 lg:px-8 mx-auto" style="background-image: url('{{ asset('images/full_bg.webp') }}')">
    <div class="flex h-full items-center">
        <main class="w-full max-w-md mx-auto p-6">
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <div class="p-4 sm:p-7">
                    <div class="text-center">
                        <h1 class="block text-2xl font-bold text-gray-800 dark:text-white">Sign up</h1>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                            Already have an account?
                            <a class="text-blue-600 decoration-2 hover:underline font-medium dark:focus:outline-none dark:focus:ring-1 dark:focus:ring-gray-600" href="{{ url('login') }}">
                                Sign in here
                            </a>
                        </p>
                    </div>
                    <hr class="my-5 border-slate-300">
                    <!-- Form -->
                    <form wire:submit.prevent='save' id="registerForm">
                        <div class="grid gap-y-4">
                            <!-- Form Group -->
                            <div>
                                <label for="name" class="block text-sm mb-2 dark:text-white">Name</label>
                                <div class="relative">
                                    <input type="text" id="name" wire:model="name" class="py-3 px-4 block w-full border border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-gray-400 dark:focus:ring-gray-600" aria-describedby="name-error">
                                    @error('name')
                                    <div class="absolute inset-y-0 end-0 flex items-center pointer-events-none pe-3">
                                        <svg class="h-5 w-5 text-red-500" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM8 4a.905.905 0 0 0-.9.995l.35 3.507a.552.552 0 0 0 1.1 0l.35-3.507A.905.905 0 0 0 8 4zm.002 6a1 1 0 1 0 0 2 1 1 0 0 0 0-2z" />
                                        </svg>
                                    </div>
                                    @enderror
                                </div>
                                @error('name')
                                <p class="text-xs text-red-600 mt-2" id="name-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="email" class="block text-sm mb-2 dark:text-white">Email address</label>
                                <div class="relative">
                                    <input type="email" id="email" wire:model="email" class="py-3 px-4 block w-full border border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-gray-400 dark:focus:ring-gray-600" aria-describedby="email-error">
                                    @error('email')
                                    <div class="absolute inset-y-0 end-0 flex items-center pointer-events-none pe-3">
                                        <svg class="h-5 w-5 text-red-500" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM8 4a.905.905 0 0 0-.9.995l.35 3.507a.552.552 0 0 0 1.1 0l.35-3.507A.905.905 0 0 0 8 4zm.002 6a1 1 0 1 0 0 2 1 1 0 0 0 0-2z" />
                                        </svg>
                                    </div>
                                    @enderror
                                </div>
                                @error('email')
                                <p class="text-xs text-red-600 mt-2" id="email-error">{{ $message }}</p>
                                @enderror
                            </div>
                            <!-- End Form Group -->

                            <!-- Form Group -->
                            <div>
                                <div class="flex justify-between items-center">
                                    <label for="password" class="block text-sm mb-2 dark:text-white">Password</label>
                                </div>
                                <div class="relative">
                                    <input type="password"
                                        id="password"
                                        wire:model="password"
                                        class="py-3 border px-4 pe-10 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-gray-400 dark:focus:ring-gray-600"
                                        aria-describedby="password-error password-requirements">
                                    <button type="button" onclick="togglePasswordRegister('password', 'togglePasswordIconRegister')" class="absolute inset-y-0 end-0 flex items-center pe-3 cursor-pointer">
                                        <svg id="togglePasswordIconRegister" class="h-5 w-5 text-gray-400 hover:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>
                                    @error('password')
                                    <div class="absolute inset-y-0 end-8 flex items-center pointer-events-none pe-3">
                                        <svg class="h-5 w-5 text-red-500" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM8 4a.905.905 0 0 0-.9.995l.35 3.507a.552.552 0 0 0 1.1 0l.35-3.507A.905.905 0 0 0 8 4zm.002 6a1 1 0 1 0 0 2 1 1 0 0 0 0-2z" />
                                        </svg>
                                    </div>
                                    @enderror
                                </div>

                                @error('password')
                                <p class="text-xs text-red-600 mt-2" id="password-error">{{ $message }}</p>
                                @enderror
                            </div>
                            <!-- End Form Group -->

                            <!-- reCAPTCHA hidden input -->
                            <div>
                                <input type="hidden" id="g-recaptcha-response" wire:model="g_recaptcha_response" aria-describedby="recaptcha-error">
                                @error('g_recaptcha_response')
                                <div class="mt-2">
                                    <p class="text-xs text-red-600" id="recaptcha-error">{{ $message }}</p>
                                </div>
                                @enderror
                            </div>

                            <!-- Submit Button -->
                            <button type="button" id="submit-btn" onclick="handleSubmit(event)" class="w-full py-3 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 disabled:pointer-events-none dark:focus:outline-none dark:focus:ring-1 dark:focus:ring-gray-600">
                                <span id="submit-text">Sign up</span>
                                <div id="loading-spinner" class="hidden animate-spin w-4 h-4 border-2 border-white border-t-transparent rounded-full" role="status" aria-label="loading">
                                </div>
                            </button>
                        </div>
                    </form>
                    <!-- End Form -->
                </div>
            </div>
        </main>
    </div>
</div>

@push('scripts')
<script>
    function togglePasswordRegister(inputId, iconId) {
        const passwordInput = document.getElementById(inputId);
        const toggleIcon = document.getElementById(iconId);

        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />';
        } else {
            passwordInput.type = 'password';
            toggleIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />';
        }
    }

    // Auto-refreshes the reCAPTCHA token: retries silently a couple of times
    // before giving up, instead of failing on the first hiccup.
    function getRecaptchaToken(siteKey, retriesLeft = 2) {
        return new Promise(function(resolve, reject) {
            function attempt(remaining) {
                grecaptcha.ready(function() {
                    grecaptcha.execute(siteKey, {
                        action: 'register'
                    }).then(resolve).catch(function(error) {
                        console.error('reCAPTCHA error:', error);

                        if (remaining > 0) {
                            console.log('Refreshing reCAPTCHA token, attempts left:', remaining);
                            setTimeout(function() {
                                attempt(remaining - 1);
                            }, 500);
                        } else {
                            reject(error);
                        }
                    });
                });
            }
            attempt(retriesLeft);
        });
    }

    function handleSubmit(event) {
        event.preventDefault();

        const submitBtn = document.getElementById('submit-btn');
        const submitText = document.getElementById('submit-text');
        const loadingSpinner = document.getElementById('loading-spinner');
        const siteKey = '{{ config("services.recaptcha.site_key") }}';

        // Disable button and show loading
        submitBtn.disabled = true;
        submitText.textContent = 'Processing...';
        loadingSpinner.classList.remove('hidden');

        if (typeof grecaptcha !== 'undefined' && siteKey) {
            console.log('Starting reCAPTCHA verification...');

            getRecaptchaToken(siteKey).then(function(token) {
                console.log('reCAPTCHA token received:', token.substring(0, 50) + '...');

                // Set token to hidden input
                document.getElementById("g-recaptcha-response").value = token;

                // Update Livewire property
                @this.set('g_recaptcha_response', token).then(() => {
                    console.log('Token set in Livewire, submitting form...');
                    @this.save();
                });
            }).catch(function(error) {
                console.error('reCAPTCHA verification failed after retries:', error);

                // Reset button state so the user can try again
                submitBtn.disabled = false;
                submitText.textContent = 'Sign up';
                loadingSpinner.classList.add('hidden');

                @this.call('recaptchaFailed');
            });
        } else {
            @this.save();
        }
    }

    // Listen for Livewire events to reset button state
    document.addEventListener('livewire:initialized', function() {
        Livewire.on('resetSubmitButton', function() {
            const submitBtn = document.getElementById('submit-btn');
            const submitText = document.getElementById('submit-text');
            const loadingSpinner = document.getElementById('loading-spinner');

            submitBtn.disabled = false;
            submitText.textContent = 'Sign up';
            loadingSpinner.classList.add('hidden');
        });
    });
</script>
@endpush