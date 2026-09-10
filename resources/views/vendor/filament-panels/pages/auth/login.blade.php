<x-filament-panels::page.simple>
    @if (filament()->hasRegistration())
        <x-slot name="subheading">
            {{ __('filament-panels::pages/auth/login.actions.register.before') }}

            {{ $this->registerAction }}
        </x-slot>
    @endif

    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, scopes: $this->getRenderHookScopes()) }}

    <x-filament-panels::form id="form" wire:submit="authenticate">
        {{ $this->form }}

        <x-filament-panels::form.actions
            :actions="$this->getCachedFormActions()"
            :full-width="$this->hasFullWidthFormActions()"
        />
    </x-filament-panels::form>

    @if ($this->hasSsoLogin())
        <div class="mt-4 flex items-center gap-3" style="margin-top: 1rem; display: flex; align-items: center; gap: 0.75rem;">
            <div class="flex-1 border-t border-gray-200 dark:border-gray-700" style="flex: 1 1 0%; border-top: 1px solid #e5e7eb;"></div>
            <span class="text-xs text-gray-500 dark:text-gray-400" style="font-size: 0.75rem; color: #6b7280;">atau</span>
            <div class="flex-1 border-t border-gray-200 dark:border-gray-700" style="flex: 1 1 0%; border-top: 1px solid #e5e7eb;"></div>
        </div>

        <a
            href="{{ $this->ssoLoginUrl() }}"
            style="background-color: #16a34a !important; color: #ffffff !important; display: flex !important; width: 100% !important; align-items: center !important; justify-content: center !important; gap: 0.5rem !important; border-radius: 0.5rem !important; padding: 0.625rem 1rem !important; font-size: 0.875rem !important; font-weight: 500 !important; text-decoration: none !important; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important; margin-top: 1rem !important; transition: background-color 0.2s;"
            onmouseover="this.style.backgroundColor='#15803d'"
            onmouseout="this.style.backgroundColor='#16a34a'"
        >
            <svg style="width: 1.25rem; height: 1.25rem; color: #ffffff;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
            <span style="color: #ffffff !important; font-weight: 500 !important;">Single Sign-On</span>
            <img src="{{ asset('images/logo-Iam-ESDM.png') }}" alt="IAM ESDM Logo" style="height: 1.25rem; width: auto; object-fit: contain; margin-left: 0.25rem;" />
        </a>
    @endif

    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, scopes: $this->getRenderHookScopes()) }}
</x-filament-panels::page.simple>
