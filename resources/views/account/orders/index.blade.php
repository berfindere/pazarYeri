<x-layouts::app title="Siparişlerim">
    <flux:heading size="xl" level="1">Siparişlerim</flux:heading>

    <div class="mt-6 space-y-4">
        @forelse ($orders as $order)
            <article class="relative flex flex-wrap items-center justify-between gap-4 rounded-xl border border-zinc-200 p-5 hover:border-accent">
                <div>
                    <h2 class="font-semibold"><a href="{{ route('account.orders.show', $order) }}" class="after:absolute after:inset-0">{{ $order->order_number }}</a></h2>
                    <p class="text-sm text-zinc-600">{{ $order->created_at->translatedFormat('j F Y, H:i') }}</p>
                    <p class="mt-1 text-sm text-zinc-700">{{ $order->items->take(2)->pluck('product_name')->join(', ') }}{{ $order->items->count() > 2 ? ' ve '.($order->items->count() - 2).' ürün daha' : '' }}</p>
                </div>
                <x-money :amount="$order->total" class="font-semibold" />
            </article>
        @empty
            <x-empty-state title="Henüz siparişiniz yok">Satın aldığınız ürünleri buradan takip edebilirsiniz.</x-empty-state>
        @endforelse
    </div>

    <div class="mt-8">{{ $orders->links() }}</div>
</x-layouts::app>
