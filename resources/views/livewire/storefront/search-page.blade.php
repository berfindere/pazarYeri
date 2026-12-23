<div>
    <h1 class="text-2xl font-semibold">{{ $term === '' ? 'Tüm ürünler' : "\"{$term}\" için sonuçlar" }}</h1>

    @include('livewire.storefront.partials.product-browser', $term === '' ? [] : ['defaultSortLabel' => 'Önerilen'])
</div>
