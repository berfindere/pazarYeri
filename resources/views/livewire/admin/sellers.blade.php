<section>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <flux:heading size="xl" level="1">Satıcılar</flux:heading>
        <flux:select wire:model.live="status" aria-label="Duruma göre filtrele" class="max-w-48">
            <flux:select.option value="">Tüm durumlar</flux:select.option>
            @foreach (\App\Enums\SellerStatus::cases() as $option)
                <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <flux:table :paginate="$this->sellers" class="mt-6">
        <flux:table.columns>
            <flux:table.column>Mağaza</flux:table.column>
            <flux:table.column>Başvuran</flux:table.column>
            <flux:table.column>Vergi no</flux:table.column>
            <flux:table.column align="end">Ürün</flux:table.column>
            <flux:table.column>Durum</flux:table.column>
            <flux:table.column><span class="sr-only">İşlemler</span></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->sellers as $seller)
                <flux:table.row :key="$seller->id">
                    <flux:table.cell variant="strong">{{ $seller->store_name }}</flux:table.cell>
                    <flux:table.cell>{{ $seller->user->name }}<br>{{ $seller->user->email }}</flux:table.cell>
                    <flux:table.cell class="tabular-nums">{{ $seller->tax_number }}</flux:table.cell>
                    <flux:table.cell align="end" class="tabular-nums">{{ $seller->products_count }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" :color="match ($seller->status) { \App\Enums\SellerStatus::Approved => 'green', \App\Enums\SellerStatus::Rejected => 'red', default => 'amber' }">{{ $seller->status->label() }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell align="end">
                        @if ($seller->status !== \App\Enums\SellerStatus::Approved)
                            <flux:button size="sm" variant="primary" wire:click="approve({{ $seller->id }})">Onayla</flux:button>
                        @endif
                        @if ($seller->status !== \App\Enums\SellerStatus::Rejected)
                            <flux:button size="sm" wire:click="reject({{ $seller->id }})" wire:confirm="{{ $seller->store_name }} reddedilsin mi? Ürünleri vitrinden kalkar.">Reddet</flux:button>
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="6">Bu durumda satıcı yok.</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
