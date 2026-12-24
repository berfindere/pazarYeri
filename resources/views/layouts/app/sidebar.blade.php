<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('home') }}" />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                @role('admin')
                    <flux:sidebar.group heading="Yönetim" class="grid">
                        <flux:sidebar.item icon="home" :href="route('admin.dashboard')" :current="request()->routeIs('admin.dashboard')" wire:navigate>Panel</flux:sidebar.item>
                        <flux:sidebar.item icon="tag" :href="route('admin.categories')" :current="request()->routeIs('admin.categories')" wire:navigate>Kategoriler</flux:sidebar.item>
                        <flux:sidebar.item icon="building-storefront" :href="route('admin.sellers')" :current="request()->routeIs('admin.sellers')" wire:navigate>Satıcılar</flux:sidebar.item>
                        <flux:sidebar.item icon="star" :href="route('admin.reviews')" :current="request()->routeIs('admin.reviews')" wire:navigate>Yorumlar</flux:sidebar.item>
                    </flux:sidebar.group>
                @endrole

                @if (auth()->user()->isApprovedSeller())
                    <flux:sidebar.group heading="Mağazam" class="grid">
                        <flux:sidebar.item icon="building-storefront" :href="route('seller.dashboard')" :current="request()->routeIs('seller.dashboard')" wire:navigate>Satıcı paneli</flux:sidebar.item>
                        <flux:sidebar.item icon="cube" :href="route('seller.products')" :current="request()->routeIs('seller.products*')" wire:navigate>Ürünlerim</flux:sidebar.item>
                        <flux:sidebar.item icon="truck" :href="route('seller.orders')" :current="request()->routeIs('seller.orders*')" wire:navigate>Siparişler</flux:sidebar.item>
                        <flux:sidebar.item icon="arrow-uturn-left" :href="route('seller.returns')" :current="request()->routeIs('seller.returns')" wire:navigate>İade talepleri</flux:sidebar.item>
                    </flux:sidebar.group>
                @endif

                <flux:sidebar.group heading="Hesap" class="grid">
                    <flux:sidebar.item icon="user" :href="route('account.dashboard')" :current="request()->routeIs('account.dashboard')" wire:navigate>Hesabım</flux:sidebar.item>
                    <flux:sidebar.item icon="bell" :href="route('account.notifications')" :current="request()->routeIs('account.notifications')" :badge="auth()->user()->unreadNotifications()->count() ?: null" wire:navigate>Bildirimler</flux:sidebar.item>
                    <flux:sidebar.item icon="shopping-bag" :href="route('account.orders')" :current="request()->routeIs('account.orders*')" wire:navigate>Siparişlerim</flux:sidebar.item>
                    <flux:sidebar.item icon="heart" :href="route('account.favorites')" :current="request()->routeIs('account.favorites')" wire:navigate>Favorilerim</flux:sidebar.item>
                    <flux:sidebar.item icon="map-pin" :href="route('account.addresses')" :current="request()->routeIs('account.addresses')" wire:navigate>Adreslerim</flux:sidebar.item>
                    @unless (auth()->user()->isApprovedSeller() || auth()->user()->hasRole('admin'))
                        <flux:sidebar.item icon="building-storefront" :href="route('seller.apply')" :current="request()->routeIs('seller.apply')" wire:navigate>Satıcı ol</flux:sidebar.item>
                    @endunless
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="arrow-uturn-left" :href="route('home')">Siteye dön</flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
