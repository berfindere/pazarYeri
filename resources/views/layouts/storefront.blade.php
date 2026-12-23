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
                    {{-- Hata sayfalarında oturum olmayabildiği için $errors gerektirmeyen düz input kullanılır. --}}
                    <div class="relative">
                        <flux:icon.magnifying-glass variant="mini" class="pointer-events-none absolute inset-y-0 start-3 my-auto text-zinc-500" />
                        <input name="q" type="search" value="{{ request()->string('q') }}" placeholder="Ürün veya marka ara" aria-label="Sitede ara" class="h-10 w-full rounded-lg border border-zinc-300 bg-white ps-10 pe-3 text-sm outline-none placeholder:text-zinc-500 focus-visible:ring-2 focus-visible:ring-accent" />
                    </div>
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

                    <flux:button variant="ghost" icon="shopping-cart" :href="route('cart')">
                        <span class="max-sm:sr-only">Sepetim</span>
                    </flux:button>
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
                <nav aria-label="Alt menü" class="flex gap-6">
                    <a href="{{ route('home') }}" class="hover:text-accent">Ana sayfa</a>
                    <a href="{{ route('dashboard') }}" class="hover:text-accent">Hesabım</a>
                    <a href="{{ route('cart') }}" class="hover:text-accent">Sepetim</a>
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
