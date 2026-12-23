<section>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <flux:heading size="xl" level="1">Ürünlerim</flux:heading>
        <div class="flex flex-wrap gap-3">
            <flux:input wire:model.live.debounce.300ms="term" icon="magnifying-glass" placeholder="Ürün ara" aria-label="Ürünlerimde ara" class="max-w-56" />
            <flux:button variant="primary" icon="plus" :href="route('seller.products.create')" wire:navigate>Yeni ürün</flux:button>
        </div>
    </div>

    <flux:table :paginate="$this->products" class="mt-6">
        <flux:table.columns>
            <flux:table.column>Ürün</flux:table.column>
            <flux:table.column>Kategori</flux:table.column>
            <flux:table.column>Varyant stokları</flux:table.column>
            <flux:table.column>Satışta</flux:table.column>
            <flux:table.column><span class="sr-only">İşlemler</span></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->products as $product)
                <flux:table.row :key="$product->id">
                    <flux:table.cell variant="strong">
                        <div class="flex items-center gap-3">
                            <img src="{{ $product->getFirstMediaUrl('images', 'thumb') }}" alt="" class="size-12 rounded-lg object-cover">
                            {{ $product->name }}
                        </div>
                    </flux:table.cell>
                    <flux:table.cell>{{ $product->category->name }}</flux:table.cell>
                    <flux:table.cell>
                        <details>
                            <summary class="cursor-pointer tabular-nums">Toplam {{ $product->variants->sum('stock') }}</summary>
                            <ul class="mt-2 space-y-2">
                                @foreach ($product->variants as $variant)
                                    @php($label = collect([$variant->color, $variant->size])->filter()->join(' / ') ?: 'Tek seçenek')
                                    <li wire:key="variant-{{ $variant->id }}" class="flex items-center justify-between gap-3">
                                        <span>{{ $label }}</span>
                                        <input type="number" min="0" value="{{ $variant->stock }}" aria-label="{{ $product->name }}, {{ $label }} stoğu" x-on:change="$wire.updateStock({{ $variant->id }}, $event.target.value)" class="h-9 w-24 rounded-lg border border-zinc-300 px-2 text-end tabular-nums">
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    </flux:table.cell>
                    <flux:table.cell>
                        <flux:switch :checked="$product->status === \App\Enums\ProductStatus::Active" wire:click="toggleStatus({{ $product->id }})" aria-label="{{ $product->name }} satışta" />
                    </flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('seller.products.edit', $product)" wire:navigate aria-label="{{ $product->name }} ürününü düzenle" />
                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $product->id }})" wire:confirm="{{ $product->name }} silinsin mi?" aria-label="{{ $product->name }} ürününü sil" />
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="5">{{ $term === '' ? 'Henüz ürün eklemediniz.' : 'Aramanıza uyan ürün yok.' }}</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
