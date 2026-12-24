@php($status = $subOrder->status)

<section>
    <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('seller.orders')" wire:navigate>Siparişler</flux:button>

    <div class="mt-3 flex flex-wrap items-center gap-3">
        <flux:heading size="xl" level="1">Sipariş {{ $subOrder->order->order_number }}</flux:heading>
        <flux:badge :color="$status->color()" data-test="status">{{ $status->label() }}</flux:badge>
    </div>
    <flux:subheading>{{ $subOrder->created_at->translatedFormat('j F Y, H:i') }}</flux:subheading>

    <div class="mt-6 grid items-start gap-6 xl:grid-cols-[1fr_22rem]">
        <ul class="divide-y divide-zinc-200 rounded-xl border border-zinc-200">
            @foreach ($subOrder->items as $item)
                <li class="flex items-center gap-4 p-4">
                    <img src="{{ $item->variant?->product?->getFirstMediaUrl('images', 'thumb') ?: '/images/urun-yok.svg' }}" alt="" class="size-16 rounded-lg object-cover">
                    <div class="flex-1">
                        <p class="font-medium">{{ $item->product_name }}</p>
                        <p class="text-sm text-zinc-600">{{ $item->quantity }} x <x-money :amount="$item->price" /></p>
                        @if ($item->returnRequest)
                            <p class="text-sm text-zinc-700">İade talebi: {{ $item->returnRequest->status->label() }}</p>
                        @endif
                    </div>
                    <x-money :amount="$item->price * $item->quantity" class="font-semibold" />
                </li>
            @endforeach
        </ul>

        <div class="space-y-6">
            <section class="rounded-xl border border-zinc-200 p-5">
                <h2 class="font-semibold">Sıradaki işlem</h2>

                @if ($status === \App\Enums\SubOrderStatus::Pending)
                    <flux:text class="mt-1">Siparişi onaylayıp hazırlamaya başlayın.</flux:text>
                    <flux:button variant="primary" wire:click="prepare" class="mt-4 w-full">Onayla ve hazırla</flux:button>
                @elseif ($status === \App\Enums\SubOrderStatus::Preparing)
                    <form wire:submit="ship" class="mt-4 space-y-4">
                        <flux:input wire:model="cargoCompany" label="Kargo firması" />
                        <flux:input wire:model="trackingNumber" label="Takip numarası" />
                        <flux:button type="submit" variant="primary" class="w-full">Kargoya verdim</flux:button>
                    </form>
                @elseif ($status === \App\Enums\SubOrderStatus::Shipped)
                    <flux:text class="mt-1">{{ $subOrder->cargo_company }}, takip no: {{ $subOrder->tracking_number }}</flux:text>
                    <flux:button variant="primary" wire:click="deliver" wire:confirm="Sipariş müşteriye teslim edildi mi?" class="mt-4 w-full">Teslim edildi</flux:button>
                @else
                    <flux:text class="mt-1">Bu siparişte yapılacak işlem yok.</flux:text>
                @endif

                @if ($status->canTransitionTo(\App\Enums\SubOrderStatus::Cancelled))
                    <flux:button variant="danger" wire:click="cancel" wire:confirm="Sipariş iptal edilsin mi? Müşterinin ödemesi iade edilir, bu işlem geri alınamaz." class="mt-3 w-full">Siparişi iptal et</flux:button>
                @endif
            </section>

            <section class="rounded-xl border border-zinc-200 p-5 text-sm">
                <h2 class="mb-2 text-base font-semibold">Teslimat</h2>
                <p>{{ $subOrder->order->user?->name ?? 'Silinmiş hesap' }}</p>
                <p>{{ $subOrder->order->address['full_address'] }}</p>
                <p>{{ $subOrder->order->address['district'] }} / {{ $subOrder->order->address['city'] }}</p>
            </section>

            <section class="rounded-xl border border-zinc-200 p-5 text-sm">
                <h2 class="mb-2 text-base font-semibold">Kazanç</h2>
                <dl class="space-y-2">
                    <div class="flex justify-between"><dt>Ürün tutarı</dt><dd><x-money :amount="$subOrder->subtotal" /></dd></div>
                    <div class="flex justify-between"><dt>Platform komisyonu</dt><dd>-<x-money :amount="$subOrder->commission_amount" /></dd></div>
                    <div class="flex justify-between border-t border-zinc-200 pt-2 font-semibold"><dt>Size kalan</dt><dd><x-money :amount="$subOrder->subtotal - $subOrder->commission_amount" /></dd></div>
                </dl>
            </section>
        </div>
    </div>
</section>
