{{-- WithProductFilters kullanan sayfaların ortak filtre ve ürün listesi --}}
<div class="mt-6 grid gap-6 lg:grid-cols-[15rem_1fr]" x-data="{ filters: false }">
    <aside aria-label="Filtreler">
        <flux:button class="w-full lg:hidden" icon="adjustments-horizontal" x-on:click="filters = ! filters" x-bind:aria-expanded="filters">Filtrele</flux:button>

        <div class="space-y-5 max-lg:mt-4 max-lg:rounded-xl max-lg:border max-lg:border-zinc-200 max-lg:bg-white max-lg:p-4 lg:block" x-bind:class="filters ? '' : 'max-lg:hidden'">
            @if ($this->categoryOptions->isNotEmpty())
                <flux:select wire:model.live="categorySlug" label="Kategori">
                    <flux:select.option value="">Tümü</flux:select.option>
                    @foreach ($this->categoryOptions as $option)
                        <flux:select.option :value="$option->slug">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif

            <flux:select wire:model.live="brand" label="Marka">
                <flux:select.option value="">Tümü</flux:select.option>
                @foreach ($this->brandOptions as $option)
                    <flux:select.option :value="$option->slug">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <fieldset>
                <legend class="mb-2 text-sm font-medium">Fiyat (TL)</legend>
                <div class="flex items-center gap-2">
                    <flux:input wire:model.live.debounce.500ms="min" type="number" min="0" placeholder="En az" aria-label="En düşük fiyat" />
                    <flux:input wire:model.live.debounce.500ms="max" type="number" min="0" placeholder="En çok" aria-label="En yüksek fiyat" />
                </div>
            </fieldset>

            @foreach (['color' => ['Renk', $this->colorOptions], 'size' => ['Beden', $this->sizeOptions]] as $field => [$label, $options])
                @if ($options->isNotEmpty())
                    <flux:select wire:model.live="{{ $field }}" :label="$label" wire:key="filter-{{ $field }}">
                        <flux:select.option value="">Tümü</flux:select.option>
                        @foreach ($options as $option)
                            <flux:select.option :value="$option">{{ $option }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @endif
            @endforeach

            <flux:select wire:model.live="rating" label="Puan">
                <flux:select.option value="">Tümü</flux:select.option>
                @foreach ([4, 3, 2] as $stars)
                    <flux:select.option :value="$stars">{{ $stars }} ve üzeri</flux:select.option>
                @endforeach
            </flux:select>

            @if ($this->hasActiveFilters())
                <flux:button wire:click="clearFilters" icon="x-mark" class="w-full">Filtreleri temizle</flux:button>
            @endif
        </div>
    </aside>

    <div>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <p class="text-sm text-zinc-600" aria-live="polite">{{ $this->products->total() }} ürün</p>

            <flux:select wire:model.live="sort" aria-label="Sıralama" class="max-w-56">
                @isset($defaultSortLabel)
                    <flux:select.option value="">{{ $defaultSortLabel }}</flux:select.option>
                @endisset
                @foreach (\App\Enums\ProductSort::cases() as $option)
                    <flux:select.option :value="$option === \App\Enums\ProductSort::Newest && ! isset($defaultSortLabel) ? '' : $option->value">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <div class="mt-4" wire:loading.class="opacity-50">
            @if ($this->products->isEmpty())
                <x-empty-state title="Ürün bulunamadı">
                    {{ $this->hasActiveFilters() ? 'Filtreleri azaltıp tekrar deneyin.' : 'Farklı bir kelime deneyin veya üstteki menüden kategorilere göz atın.' }}
                </x-empty-state>
            @else
                <x-product-grid :products="$this->products" class="lg:grid-cols-3 xl:grid-cols-4" />
                <div class="mt-8">{{ $this->products->links() }}</div>
            @endif
        </div>
    </div>
</div>
