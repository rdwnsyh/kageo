<div class="w-full max-w-md mx-auto p-6">
    <div class="mt-7 bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-gray-800 dark:border-gray-700">
        <div class="p-4 sm:p-7">
            <div class="text-center">
                <h1 class="block text-2xl font-bold text-gray-800 dark:text-white">Password Expired</h1>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    Your password has expired. Please create a new password.
                </p>
            </div>

            <form wire:submit="save" class="mt-5">
                <!-- Current Password -->
                <div class="mb-4">
                    <label class="block text-sm mb-2 dark:text-white">Current Password</label>
                    <input type="password"
                        wire:model="current_password"
                        class="py-3 px-4 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('current_password')
                    <p class="text-xs text-red-600 mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <!-- New Password -->
                <div class="mb-4">
                    <label class="block text-sm mb-2 dark:text-white">New Password</label>
                    <input type="password"
                        wire:model="password"
                        class="py-3 px-4 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('password')
                    <p class="text-xs text-red-600 mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Confirm Password -->
                <div class="mb-4">
                    <label class="block text-sm mb-2 dark:text-white">Confirm Password</label>
                    <input type="password"
                        wire:model="password_confirmation"
                        class="py-3 px-4 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <!-- Success/Error Messages -->
                @if (session()->has('success'))
                <div class="mb-4 p-4 bg-green-50 border border-green-200 text-sm text-green-600 rounded-lg">
                    {{ session('success') }}
                </div>
                @endif

                @if (session()->has('error'))
                <div class="mb-4 p-4 bg-red-50 border border-red-200 text-sm text-red-600 rounded-lg">
                    {{ session('error') }}
                </div>
                @endif

                <button type="submit" class="w-full py-3 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700">
                    Update Password
                </button>

                <!-- Back Link -->
                @if(!auth()->user()->passwordHasExpired())
                <div class="mt-3 text-center">
                    <a href="{{ url()->previous() }}" class="text-sm text-gray-600 hover:text-blue-600">
                        Back to previous page
                    </a>
                </div>
                @endif
            </form>
        </div>
    </div>
</div>