<x-layouts::app title="Satıcı paneli">
    <flux:heading size="xl" level="1">{{ $seller->store_name }}</flux:heading>
    <flux:subheading>Satıcı paneli</flux:subheading>

    <div class="mt-6 flex flex-wrap gap-3">
        <flux:button :href="route('seller.products.create')" variant="primary" icon="plus" wire:navigate>Yeni ürün</flux:button>
        <flux:button :href="route('stores.show', $seller)">Mağaza sayfamı gör</flux:button>
    </div>

    <dl class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 p-4">
            <dt class="text-sm text-zinc-600">Ürün</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $seller->products_count }}</dd>
        </div>
        <div class="rounded-xl border border-zinc-200 p-4">
            <dt class="text-sm text-zinc-600">Mağaza durumu</dt>
            <dd class="mt-1 text-2xl font-semibold">{{ $seller->status->label() }}</dd>
        </div>
    </dl>
</x-layouts::app>
