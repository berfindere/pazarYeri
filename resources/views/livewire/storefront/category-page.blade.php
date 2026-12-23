<div>
    <flux:breadcrumbs>
        <flux:breadcrumbs.item :href="route('home')">Ana sayfa</flux:breadcrumbs.item>
        @if ($category->parent)
            <flux:breadcrumbs.item :href="route('categories.show', $category->parent)">{{ $category->parent->name }}</flux:breadcrumbs.item>
        @endif
        <flux:breadcrumbs.item>{{ $category->name }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">{{ $category->name }}</h1>
            <p class="text-sm text-zinc-600">{{ $this->products->total() }} ürün</p>
        </div>

        <flux:select wire:model.live="sort" aria-label="Sıralama" class="max-w-56">
            @foreach (\App\Enums\ProductSort::cases() as $option)
                <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    @if ($category->children->isNotEmpty())
        <ul class="mt-4 flex flex-wrap gap-2">
            @foreach ($category->children as $child)
                <li><flux:button size="sm" :href="route('categories.show', $child)">{{ $child->name }}</flux:button></li>
            @endforeach
        </ul>
    @endif

    <div class="mt-6" wire:loading.class="opacity-50">
        @if ($this->products->isEmpty())
            <x-empty-state title="Bu kategoride henüz ürün yok">Diğer kategorilere üstteki menüden göz atabilirsiniz.</x-empty-state>
        @else
            <x-product-grid :products="$this->products" />
            <div class="mt-8">{{ $this->products->links() }}</div>
        @endif
    </div>
</div>
