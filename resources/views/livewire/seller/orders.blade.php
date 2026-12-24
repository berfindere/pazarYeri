<section>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <flux:heading size="xl" level="1">Siparişler</flux:heading>
        <flux:select wire:model.live="status" aria-label="Duruma göre filtrele" class="max-w-52">
            <flux:select.option value="">Tüm durumlar</flux:select.option>
            @foreach (\App\Enums\SubOrderStatus::cases() as $option)
                <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <flux:table :paginate="$this->orders" class="mt-6">
        <flux:table.columns>
            <flux:table.column>Sipariş</flux:table.column>
            <flux:table.column>Müşteri</flux:table.column>
            <flux:table.column>Ürün</flux:table.column>
            <flux:table.column align="end">Tutar</flux:table.column>
            <flux:table.column>Durum</flux:table.column>
            <flux:table.column><span class="sr-only">İşlemler</span></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->orders as $subOrder)
                <flux:table.row :key="$subOrder->id">
                    <flux:table.cell variant="strong">{{ $subOrder->order->order_number }}<br><span class="font-normal text-zinc-600">{{ $subOrder->created_at->translatedFormat('j M Y, H:i') }}</span></flux:table.cell>
                    <flux:table.cell>{{ $subOrder->order->user?->name ?? 'Silinmiş hesap' }}</flux:table.cell>
                    <flux:table.cell>{{ $subOrder->items->sum('quantity') }} adet</flux:table.cell>
                    <flux:table.cell align="end"><x-money :amount="$subOrder->subtotal" /></flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" :color="$subOrder->status->color()">{{ $subOrder->status->label() }}</flux:badge></flux:table.cell>
                    <flux:table.cell align="end"><flux:button size="sm" :href="route('seller.orders.show', $subOrder)" wire:navigate aria-label="{{ $subOrder->order->order_number }} siparişini aç">Aç</flux:button></flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="6">{{ $status === '' ? 'Henüz siparişiniz yok.' : 'Bu durumda sipariş yok.' }}</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
