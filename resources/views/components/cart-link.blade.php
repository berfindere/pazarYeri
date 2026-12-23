@inject('cart', \App\Services\CartService::class)

<a
    href="{{ route('cart') }}"
    x-data="{ count: {{ $cart->count() }} }"
    x-on:cart-updated.window="count = $event.detail.count"
    class="flex h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-zinc-800 hover:bg-zinc-100"
>
    <span class="relative">
        <flux:icon.shopping-cart variant="mini" />
        <span x-show="count > 0" x-cloak x-text="count" class="absolute -end-2.5 -top-2.5 flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-accent px-1 text-xs font-semibold text-white tabular-nums"></span>
    </span>
    <span class="ms-1 max-sm:sr-only">Sepetim</span>
    <span class="sr-only" x-text="count > 0 ? `(${count} ürün)` : ''"></span>
</a>
