<div class="w-full h-screen bg-cover py-10 px-4 sm:px-6 lg:px-8 mx-auto" style="background-image: url('{{ asset('images/full_bg.webp') }}')">
    <div class="flex h-full items-center">
        <main class="w-full max-w-md mx-auto p-6">
            <div class="mt-7 bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-gray-800 dark:border-gray-700">
                <div class="p-4 sm:p-7">
                    <div class="text-center">
                        <h1 class="block text-2xl font-bold text-gray-800 dark:text-white">Forgot password?</h1>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                            Remember your password?
                            <a class="text-blue-600 decoration-2 hover:underline font-medium dark:focus:outline-none dark:focus:ring-1 dark:focus:ring-gray-600" href="{{ url('login') }}">
                                Sign in here
                            </a>
                        </p>
                    </div>

                    <div class="mt-5">
                        <!-- Form -->
                        <form wire:submit.prevent='save' id="forgotPasswordForm">
                            @if (session('success'))
                            <div class="mt-2 bg-green-500 mb-4 text-sm text-white rounded-lg p-4" role="alert" tabindex="-1" aria-labelledby="hs-solid-color-danger-label">
                                {{ session('success') }}
                            </div>
                            @endif

                            <div class="grid gap-y-4">
                                <!-- Form Group -->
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

                                <!-- reCAPTCHA hidden input -->
                                <div>
                                    <input type="hidden" id="g-recaptcha-response" wire:model="g_recaptcha_response" aria-describedby="recaptcha-error">
                                    @error('g_recaptcha_response')
                                    <div class="mt-2">
                                        <p class="text-xs text-red-600" id="recaptcha-error">{{ $message }}</p>
                                    </div>
                                    @enderror
                                </div>

                                <button type="button" id="submit-btn" onclick="handleForgotPasswordSubmit(event)" class="w-full py-3 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 disabled:pointer-events-none dark:focus:outline-none dark:focus:ring-1 dark:focus:ring-gray-600">
                                    <span id="submit-text">Reset password</span>
                                    <div id="loading-spinner" class="hidden animate-spin w-4 h-4 border-2 border-white border-t-transparent rounded-full" role="status" aria-label="loading">
                                    </div>
                                </button>
                            </div>
                        </form>
                        <!-- End Form -->
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

@push('scripts')
<script>
    // Auto-refreshes the reCAPTCHA token: retries silently a couple of times
    // before giving up, instead of failing on the first hiccup.
    function getForgotPasswordRecaptchaToken(siteKey, retriesLeft = 2) {
        return new Promise(function(resolve, reject) {
            function attempt(remaining) {
                grecaptcha.ready(function() {
                    grecaptcha.execute(siteKey, {
                        action: 'forgot_password'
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

    function handleForgotPasswordSubmit(event) {
        event.preventDefault();

        const submitBtn = document.getElementById('submit-btn');
        const submitText = document.getElementById('submit-text');
        const loadingSpinner = document.getElementById('loading-spinner');
        const siteKey = '{{ config("services.recaptcha.site_key") }}';

        submitBtn.disabled = true;
        submitText.textContent = 'Processing...';
        loadingSpinner.classList.remove('hidden');

        if (typeof grecaptcha !== 'undefined' && siteKey) {
            getForgotPasswordRecaptchaToken(siteKey).then(function(token) {
                document.getElementById("g-recaptcha-response").value = token;

                @this.set('g_recaptcha_response', token).then(() => {
                    @this.save();
                });
            }).catch(function(error) {
                console.error('reCAPTCHA verification failed after retries:', error);

                submitBtn.disabled = false;
                submitText.textContent = 'Reset password';
                loadingSpinner.classList.add('hidden');

                @this.call('recaptchaFailed');
            });
        } else {
            @this.save();
        }
    }

    document.addEventListener('livewire:initialized', function() {
        Livewire.on('resetSubmitButton', function() {
            const submitBtn = document.getElementById('submit-btn');
            const submitText = document.getElementById('submit-text');
            const loadingSpinner = document.getElementById('loading-spinner');

            submitBtn.disabled = false;
            submitText.textContent = 'Reset password';
            loadingSpinner.classList.add('hidden');
        });
    });
</script>
@endpush