<section>
    <flux:heading size="xl" level="1">İade talepleri</flux:heading>

    <div class="mt-6 max-w-4xl space-y-4">
        @forelse ($this->returns as $request)
            <article wire:key="return-{{ $request->id }}" class="flex flex-wrap items-start justify-between gap-4 rounded-xl border border-zinc-200 p-5">
                <div class="max-w-xl">
                    <h2 class="font-semibold">{{ $request->orderItem->product_name }} x {{ $request->orderItem->quantity }}</h2>
                    <p class="text-sm text-zinc-600">{{ $request->orderItem->subOrder->order->order_number }}, {{ $request->orderItem->subOrder->order->user?->name ?? 'Silinmiş hesap' }}</p>
                    <p class="mt-2 text-sm">{{ $request->reason }}</p>
                    <p class="mt-2 text-sm">İade tutarı: <x-money :amount="$request->refund_amount" class="font-semibold" /></p>
                </div>
                @if ($request->status === \App\Enums\ReturnStatus::Pending)
                    <div class="flex gap-2">
                        <flux:button size="sm" variant="primary" wire:click="approve({{ $request->id }})" wire:confirm="İade onaylansın mı? Tutar müşterinin kartına geri ödenir, bu işlem geri alınamaz.">Onayla</flux:button>
                        <flux:button size="sm" wire:click="reject({{ $request->id }})" wire:confirm="İade talebi reddedilsin mi?">Reddet</flux:button>
                    </div>
                @else
                    <flux:badge :color="$request->status === \App\Enums\ReturnStatus::Approved ? 'green' : 'zinc'">{{ $request->status->label() }}</flux:badge>
                @endif
            </article>
        @empty
            <x-empty-state title="İade talebi yok">Müşterileriniz iade istediğinde burada görünür.</x-empty-state>
        @endforelse
    </div>

    <div class="mt-8">{{ $this->returns->links() }}</div>
</section>
