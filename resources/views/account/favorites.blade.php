<x-layouts::app title="Favorilerim">
    <flux:heading size="xl" level="1">Favorilerim</flux:heading>

    <div class="mt-6">
        @if ($products->isEmpty())
            <x-empty-state title="Favori ürününüz yok">Beğendiğiniz ürünlerdeki kalp simgesine basın, burada toplansın.</x-empty-state>
        @else
            <x-product-grid :$products />
            <div class="mt-8">{{ $products->links() }}</div>
        @endif
    </div>
</x-layouts::app>
