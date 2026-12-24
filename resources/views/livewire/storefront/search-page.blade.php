<div>
    <h1 class="text-2xl font-semibold">{{ $term === '' ? 'Tüm ürünler' : "\"{$term}\" için sonuçlar" }}</h1>

    @if ($term !== '' && mb_strtolower($this->correctedTerm) !== mb_strtolower(trim(preg_replace('/\s+/', ' ', $term))))
        <p class="mt-2 text-zinc-700">Bu yazımla ürün bulunamadı. <strong>"{{ $this->correctedTerm }}"</strong> için sonuçlar gösteriliyor.</p>
    @endif

    @include('livewire.storefront.partials.product-browser', $term === '' ? [] : ['defaultSortLabel' => 'Önerilen'])
</div>
