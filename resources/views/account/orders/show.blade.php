<x-layouts::app :title="'Sipariş '.$order->order_number">
    @if (session('order-placed'))
        <flux:callout variant="success" icon="check-circle" class="mb-6" heading="Siparişiniz alındı">
            <flux:callout.text>
                Teşekkürler!
                {{-- E-posta gönderemeyen sunucuda bunu vaat etmeyiz. --}}
                @if (config('mail.default') !== 'log') Sipariş özeti {{ $order->user?->email }} adresine gönderilecek. @endif
            </flux:callout.text>
        </flux:callout>
    @endif

    <flux:heading size="xl" level="1">Sipariş {{ $order->order_number }}</flux:heading>
    <flux:subheading>{{ $order->created_at->translatedFormat('j F Y, H:i') }}</flux:subheading>

    <div class="mt-6 grid items-start gap-6 xl:grid-cols-[1fr_20rem]">
        <div class="space-y-6">
            @foreach ($order->subOrders as $subOrder)
                <section class="rounded-xl border border-zinc-200" aria-label="{{ $subOrder->seller->store_name }} gönderisi">
                    <header class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 px-4 py-3">
                        <h2 class="text-sm font-medium">Satıcı: {{ $subOrder->seller->store_name }}</h2>
                        <flux:badge size="sm" :color="$subOrder->status->color()">{{ $subOrder->status->label() }}</flux:badge>
                    </header>
                    <ul class="divide-y divide-zinc-200">
                        @foreach ($subOrder->items as $item)
                            <li class="flex items-center gap-4 p-4">
                                <img src="{{ $item->variant?->product?->thumbUrl() ?: '/images/urun-yok.svg' }}" alt="" class="size-16 rounded-lg object-cover">
                                <div class="flex-1">
                                    <p class="font-medium">{{ $item->product_name }}</p>
                                    <p class="text-sm text-zinc-600">{{ $item->quantity }} x <x-money :amount="$item->price" /></p>
                                    <div class="mt-2 flex flex-wrap items-center gap-3">
                                        @if ($item->variant?->product && auth()->user()->can('review', $item))
                                            <flux:button size="xs" :href="route('products.show', $item->variant->product).'#yorumlar'">Değerlendir</flux:button>
                                        @endif
                                        <livewire:account.return-item :$item :key="'return-'.$item->id" />
                                    </div>
                                </div>
                                <x-money :amount="$item->price * $item->quantity" class="font-semibold" />
                            </li>
                        @endforeach
                    </ul>
                    @if ($subOrder->tracking_number)
                        <p class="border-t border-zinc-200 px-4 py-3 text-sm">Kargo: {{ $subOrder->cargo_company }}, takip no: <span class="font-medium tabular-nums">{{ $subOrder->tracking_number }}</span></p>
                    @endif
                </section>
            @endforeach
        </div>

        <aside class="space-y-6">
            <section class="rounded-xl border border-zinc-200 p-5">
                <h2 class="mb-4 font-semibold">Ödeme özeti</h2>
                <x-order-totals :subtotal="$order->subtotal" :shipping="$order->shipping" :discount="$order->discount" :total="$order->total" />
                <p class="mt-3 text-sm text-zinc-600">Ödeme durumu: {{ $order->payment_status->label() }}</p>
            </section>
            <section class="rounded-xl border border-zinc-200 p-5 text-sm">
                <h2 class="mb-2 font-semibold">Teslimat adresi</h2>
                <p>{{ $order->address['full_address'] }}</p>
                <p>{{ $order->address['district'] }} / {{ $order->address['city'] }}</p>
            </section>
        </aside>
    </div>
</x-layouts::app>
