<x-layouts::app title="Satıcı paneli">
    <flux:heading size="xl" level="1">{{ $seller->store_name }}</flux:heading>
    <flux:subheading>Satıcı paneli</flux:subheading>

    <div class="mt-6 flex flex-wrap gap-3">
        <flux:button :href="route('seller.products.create')" variant="primary" icon="plus" wire:navigate>Yeni ürün</flux:button>
        <flux:button :href="route('stores.show', $seller)">Mağaza sayfamı gör</flux:button>
    </div>

    <dl class="mt-6 grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-zinc-200 p-4">
            <dt class="text-sm text-zinc-600">Onay bekleyen sipariş</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums"><a href="{{ route('seller.orders', ['durum' => 'pending']) }}" class="hover:text-accent">{{ $pendingOrders }}</a></dd>
        </div>
        <div class="rounded-xl border border-zinc-200 p-4">
            <dt class="text-sm text-zinc-600">Ürün</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $seller->products_count }}</dd>
        </div>
    </dl>

    <section class="mt-10">
        <h2 class="text-lg font-semibold">Kazanç</h2>
        <p class="text-sm text-zinc-600">Teslim edilen ürünlerden hesaplanır, iade edilenler düşülür.</p>

        <flux:table class="mt-3">
            <flux:table.columns>
                <flux:table.column>Dönem</flux:table.column>
                <flux:table.column align="end">Ciro</flux:table.column>
                <flux:table.column align="end">Komisyon</flux:table.column>
                <flux:table.column align="end">Net kazanç</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach (['Bu ay' => $thisMonth, 'Toplam' => $total] as $label => $earnings)
                    <flux:table.row>
                        <flux:table.cell variant="strong">{{ $label }}</flux:table.cell>
                        <flux:table.cell align="end"><x-kurus :amount="$earnings->gross" /></flux:table.cell>
                        <flux:table.cell align="end">-<x-kurus :amount="$earnings->commission" /></flux:table.cell>
                        <flux:table.cell align="end" variant="strong"><x-kurus :amount="$earnings->net" /></flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </section>

    <section class="mt-10">
        <h2 class="text-lg font-semibold">Aylık hakedişler</h2>
        <p class="text-sm text-zinc-600">Her ayın hakedişi, izleyen ayın 15'inde oluşur.</p>

        <flux:table class="mt-3">
            <flux:table.columns>
                <flux:table.column>Ay</flux:table.column>
                <flux:table.column align="end">Ciro</flux:table.column>
                <flux:table.column align="end">Komisyon</flux:table.column>
                <flux:table.column align="end">Ödenecek</flux:table.column>
                <flux:table.column>Durum</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($payouts as $payout)
                    <flux:table.row>
                        <flux:table.cell variant="strong">{{ \Carbon\CarbonImmutable::parse($payout->period.'-01')->translatedFormat('F Y') }}</flux:table.cell>
                        <flux:table.cell align="end"><x-money :amount="$payout->gross" /></flux:table.cell>
                        <flux:table.cell align="end">-<x-money :amount="$payout->commission" /></flux:table.cell>
                        <flux:table.cell align="end"><x-money :amount="$payout->net" /></flux:table.cell>
                        <flux:table.cell>{{ $payout->paid_at ? $payout->paid_at->translatedFormat('j F Y').' tarihinde ödendi' : 'Ödeme bekliyor' }}</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="5">Henüz hakedişiniz yok.</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </section>
</x-layouts::app>
