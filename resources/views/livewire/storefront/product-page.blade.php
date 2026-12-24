@php($images = $product->getMedia('images'))

<div>
    <flux:breadcrumbs>
        <flux:breadcrumbs.item :href="route('home')">Ana sayfa</flux:breadcrumbs.item>
        @if ($product->category->parent)
            <flux:breadcrumbs.item :href="route('categories.show', $product->category->parent)">{{ $product->category->parent->name }}</flux:breadcrumbs.item>
        @endif
        <flux:breadcrumbs.item :href="route('categories.show', $product->category)">{{ $product->category->name }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="mt-4 grid gap-8 lg:grid-cols-2">
        <div x-data="{ active: 0 }" wire:ignore>
            <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white">
                @forelse ($images as $image)
                    <img src="{{ $image->hasGeneratedConversion('large') ? $image->getUrl('large') : $image->getUrl() }}" alt="{{ $product->name }}, {{ $loop->iteration }}. görsel" x-show="active === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif class="aspect-square w-full object-contain">
                @empty
                    <img src="{{ $product->getFirstMediaUrl('images', 'large') }}" alt="Bu ürünün görseli yok" class="aspect-square w-full">
                @endforelse
            </div>

            @if ($images->count() > 1)
                <div class="mt-3 flex flex-wrap gap-3">
                    @foreach ($images as $image)
                        <button type="button" x-on:click="active = {{ $loop->index }}" x-bind:aria-current="active === {{ $loop->index }}" aria-label="{{ $loop->iteration }}. görseli göster" class="size-20 cursor-pointer overflow-hidden rounded-lg border-2 border-zinc-200 aria-[current=true]:border-accent">
                            <img src="{{ $image->hasGeneratedConversion('thumb') ? $image->getUrl('thumb') : $image->getUrl() }}" alt="" class="size-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            @if ($product->brand)
                <p class="text-zinc-600">{{ $product->brand->name }}</p>
            @endif
            <h1 class="text-2xl font-semibold text-balance sm:text-3xl">{{ $product->name }}</h1>
            <x-rating :average="$product->approved_reviews_avg" :count="$product->approved_reviews_count" class="mt-2" />

            @if ($this->variant)
                <p class="mt-4 flex flex-wrap items-baseline gap-3" aria-live="polite">
                    <x-money :amount="$this->variant->currentPrice()" class="text-3xl font-semibold text-accent" data-test="price" />
                    @if ($this->variant->discount_price)
                        <s class="text-zinc-500"><x-money :amount="$this->variant->price" /></s>
                    @endif
                </p>

                @if ($this->colors->isNotEmpty())
                    <fieldset class="mt-6">
                        <legend class="text-sm font-medium">Renk: {{ $this->variant->color }}</legend>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($this->colors as $color)
                                <button type="button" wire:key="color-{{ $color }}" wire:click="selectColor(@js($color))" aria-pressed="{{ $color === $this->variant->color ? 'true' : 'false' }}" class="min-h-10 cursor-pointer rounded-lg border border-zinc-300 bg-white px-4 text-sm hover:border-accent aria-pressed:border-accent aria-pressed:bg-teal-50 aria-pressed:font-semibold">{{ $color }}</button>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                @if ($this->sizes->isNotEmpty())
                    <fieldset class="mt-6">
                        <legend class="text-sm font-medium">Beden: {{ $this->variant->size }}</legend>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($this->sizes as $option)
                                <button type="button" wire:key="size-{{ $option->id }}" wire:click="selectSize(@js($option->size))" aria-pressed="{{ $option->is($this->variant) ? 'true' : 'false' }}" @class(['min-h-10 min-w-12 cursor-pointer rounded-lg border border-zinc-300 bg-white px-4 text-sm hover:border-accent aria-pressed:border-accent aria-pressed:bg-teal-50 aria-pressed:font-semibold', 'text-zinc-500 line-through' => $option->stock === 0])>
                                    {{ $option->size }}@if ($option->stock === 0)<span class="sr-only"> (stokta yok)</span>@endif
                                </button>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                <p class="mt-6 text-sm" data-test="stock" aria-live="polite">
                    @if ($this->variant->stock === 0)
                        <span class="font-medium text-red-700">Stokta yok</span>
                    @elseif ($this->variant->stock <= 5)
                        <span class="font-medium text-amber-700">Son {{ $this->variant->stock }} ürün</span>
                    @else
                        <span class="font-medium text-teal-700">Stokta var</span>
                    @endif
                </p>

                <div class="mt-4 flex items-center gap-3">
                    <flux:button variant="primary" icon="shopping-cart" wire:click="addToCart" :disabled="$this->variant->stock === 0" class="w-full sm:w-auto sm:min-w-64">Sepete ekle</flux:button>
                    <x-favorite-button :$product wire:ignore class="border border-zinc-300" />
                </div>
            @else
                <p class="mt-6 font-medium text-red-700">Bu ürün şu anda satışta değil.</p>
            @endif

            <p class="mt-6 border-t border-zinc-200 pt-4 text-sm text-zinc-600">Satıcı: <a href="{{ route('stores.show', $product->seller) }}" class="font-medium text-accent underline underline-offset-4">{{ $product->seller->store_name }}</a></p>
        </div>
    </div>

    @if ($product->description)
        <section class="mt-10 max-w-3xl">
            <h2 class="text-xl font-semibold">Ürün açıklaması</h2>
            <p class="mt-3 leading-relaxed whitespace-pre-line text-zinc-700">{{ $product->description }}</p>
        </section>
    @endif

    <livewire:storefront.product-reviews :$product />
</div>
