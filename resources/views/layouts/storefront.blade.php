<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        @livewireStyles
    </head>
    <body class="flex min-h-screen flex-col bg-zinc-50 text-zinc-900 antialiased">
        <header class="sticky top-0 z-20 border-b border-zinc-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-6 gap-y-3 px-4 py-3">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-semibold text-accent">
                    <x-app-logo-icon class="size-8" />
                    {{ config('app.name') }}
                </a>

                <form action="{{ route('search') }}" method="GET" role="search" class="order-last w-full sm:order-none sm:w-auto sm:flex-1">
                    <x-search-box />
                </form>

                <div class="ms-auto flex items-center gap-1">
                    <flux:dropdown position="bottom" align="end">
                        <flux:button variant="ghost" icon="user" icon:trailing="chevron-down">
                            <span class="max-sm:sr-only">Hesabım</span>
                        </flux:button>

                        <flux:menu>
                            @auth
                                <flux:menu.heading>{{ auth()->user()->name }}</flux:menu.heading>
                                <flux:menu.item :href="route('dashboard')" icon="squares-2x2">Panelim</flux:menu.item>
                                <flux:menu.item :href="route('account.orders')" icon="shopping-bag">Siparişlerim</flux:menu.item>
                                <flux:menu.item :href="route('account.favorites')" icon="heart">Favorilerim</flux:menu.item>
                                <flux:menu.item :href="route('profile.edit')" icon="cog-6-tooth">Ayarlar</flux:menu.item>
                                <flux:menu.separator />
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">Çıkış yap</flux:menu.item>
                                </form>
                            @else
                                <flux:menu.item :href="route('login')" icon="arrow-right-end-on-rectangle">Giriş yap</flux:menu.item>
                                <flux:menu.item :href="route('register')" icon="user-plus">Üye ol</flux:menu.item>
                            @endauth
                        </flux:menu>
                    </flux:dropdown>

                    <x-notification-link />
                    <x-cart-link />
                </div>
            </div>

            <x-mega-menu />
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8">
            {{ $slot }}
        </main>

        <footer class="border-t border-zinc-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-6 text-sm text-zinc-600">
                <p>© {{ date('Y') }} {{ config('app.name') }}</p>
                <nav aria-label="Alt menü" class="flex flex-wrap gap-6">
                    <a href="{{ route('home') }}" class="hover:text-accent">Ana sayfa</a>
                    <a href="{{ route('dashboard') }}" class="hover:text-accent">Hesabım</a>
                    <a href="{{ route('cart') }}" class="hover:text-accent">Sepetim</a>
                    <a href="{{ route('contract') }}" class="hover:text-accent">Mesafeli satış sözleşmesi</a>
                    <a href="{{ route('seller.apply') }}" class="hover:text-accent">Satıcı ol</a>
                </nav>
            </div>
        </footer>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
