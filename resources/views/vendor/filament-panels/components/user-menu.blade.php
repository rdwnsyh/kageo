@php
    $user = filament()->auth()->user();
    $items = filament()->getUserMenuItems();

    $profileItem = $items['profile'] ?? $items['account'] ?? null;
    $profileItemUrl = $profileItem?->getUrl();
    $profilePage = filament()->getProfilePage();
    $hasProfileItem = filament()->hasProfile() || filled($profileItemUrl);

    $logoutItem = $items['logout'] ?? null;

    $items = \Illuminate\Support\Arr::except($items, ['account', 'logout', 'profile']);

    $role = \App\Providers\Filament\AdminPanelProvider::getUserRole($user);
    $jabatan = '';
    if ($user && $user->nip) {
        $sipegData = \App\Providers\Filament\AdminPanelProvider::getSipegData($user->nip);
        if (!empty($sipegData['jabatan']) && $sipegData['jabatan'] !== '-') {
            $jabatan = $sipegData['jabatan'];
        }
    }
    if (empty($jabatan)) {
        $jabatan = $role;
    }
@endphp

{{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::USER_MENU_BEFORE) }}

<x-filament::dropdown
    placement="bottom-end"
    teleport
    :attributes="
        \Filament\Support\prepare_inherited_attributes($attributes)
            ->class(['fi-user-menu'])
    "
>
    <x-slot name="trigger">
        <button
            aria-label="{{ __('filament-panels::layout.actions.open_user_menu.label') }}"
            type="button"
            class="shrink-0"
        >
            <x-filament-panels::avatar.user :user="$user" />
        </button>
    </x-slot>

    @if ($profileItem?->isVisible() ?? true)
        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::USER_MENU_PROFILE_BEFORE) }}

        @if ($hasProfileItem)
            <x-filament::dropdown.list>
                <x-filament::dropdown.list.item
                    :color="$profileItem?->getColor()"
                    :href="$profileItemUrl ?? filament()->getProfileUrl()"
                    :target="($profileItem?->shouldOpenUrlInNewTab() ?? false) ? '_blank' : null"
                    tag="a"
                    class="[&_.fi-dropdown-list-item-label]:whitespace-normal [&_.fi-dropdown-list-item-label]:break-words [&_.fi-dropdown-list-item-label]:overflow-visible"
                >
                    <div class="flex flex-col gap-1 w-full max-w-[200px]">
                        <span class="font-semibold leading-tight text-gray-900 dark:text-white">
                            {{ $profileItem?->getLabel() ?? ($profilePage ? $profilePage::getLabel() : null) ?? filament()->getUserName($user) }}
                        </span>
                        <div class="flex flex-wrap items-center gap-1 mt-0.5">
                            <x-filament::badge color="primary">{{ $role }}</x-filament::badge>
                            @if($jabatan)
                                <span class="text-[11px] text-gray-500 leading-tight dark:text-gray-400">{{ $jabatan }}</span>
                            @endif
                        </div>
                    </div>
                </x-filament::dropdown.list.item>
            </x-filament::dropdown.list>
        @else
            <x-filament::dropdown.header
                :color="$profileItem?->getColor()"
                class="[&_.fi-dropdown-header-label]:whitespace-normal [&_.fi-dropdown-header-label]:break-words [&_.fi-dropdown-header-label]:overflow-visible"
            >
                <div class="flex flex-col gap-1 w-full max-w-[200px]">
                    <span class="font-semibold leading-tight text-gray-900 dark:text-white">
                        {{ $profileItem?->getLabel() ?? filament()->getUserName($user) }}
                    </span>
                    <div class="flex flex-wrap items-center gap-1 mt-0.5">
                        <x-filament::badge color="primary">{{ $role }}</x-filament::badge>
                        @if($jabatan)
                            <span class="text-[11px] text-gray-500 leading-tight dark:text-gray-400">{{ $jabatan }}</span>
                        @endif
                    </div>
                </div>
            </x-filament::dropdown.header>
        @endif

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::USER_MENU_PROFILE_AFTER) }}
    @endif

    @if (filament()->hasDarkMode() && (! filament()->hasDarkModeForced()))
        <x-filament::dropdown.list>
            <x-filament-panels::theme-switcher />
        </x-filament::dropdown.list>
    @endif

    <x-filament::dropdown.list>
        @foreach ($items as $key => $item)
            @php
                $itemPostAction = $item->getPostAction();
            @endphp

            <x-filament::dropdown.list.item
                :action="$itemPostAction"
                :color="$item->getColor()"
                :href="$item->getUrl()"
                :icon="$item->getIcon()"
                :method="filled($itemPostAction) ? 'post' : null"
                :tag="filled($itemPostAction) ? 'form' : 'a'"
                :target="$item->shouldOpenUrlInNewTab() ? '_blank' : null"
            >
                {{ $item->getLabel() }}
            </x-filament::dropdown.list.item>
        @endforeach

        <x-filament::dropdown.list.item
            :action="$logoutItem?->getUrl() ?? filament()->getLogoutUrl()"
            :color="$logoutItem?->getColor()"
            :icon="$logoutItem?->getIcon() ?? \Filament\Support\Facades\FilamentIcon::resolve('panels::user-menu.logout-button') ?? 'heroicon-m-arrow-left-on-rectangle'"
            method="post"
            tag="form"
        >
            {{ $logoutItem?->getLabel() ?? __('filament-panels::layout.actions.logout.label') }}
        </x-filament::dropdown.list.item>
    </x-filament::dropdown.list>
</x-filament::dropdown>

{{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::USER_MENU_AFTER) }}
