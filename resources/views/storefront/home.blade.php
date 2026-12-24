<x-layouts::storefront>
    <h1 class="sr-only">{{ config('app.name') }}</h1>

    @if ($banners->isNotEmpty())
        <x-banner-slider :$banners />
    @endif

    <section class="mt-10">
        <h2 class="text-xl font-semibold">Öne çıkan kategoriler</h2>

        <div class="mt-4 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-5">
            @foreach ($categories as $category)
                <a href="{{ route('categories.show', $category) }}" class="rounded-xl border border-zinc-200 bg-white p-4 hover:border-accent sm:p-5">
                    <span class="font-semibold">{{ $category->name }}</span>
                    <span class="mt-1 block text-sm text-zinc-600">{{ $category->children->count() }} alt kategori</span>
                </a>
            @endforeach
        </div>
    </section>

    @foreach (['Çok satanlar' => $bestSellers, 'Yeni gelenler' => $newArrivals] as $title => $products)
        @if ($products->isNotEmpty())
            <section class="mt-10">
                <h2 class="text-xl font-semibold">{{ $title }}</h2>
                <x-product-grid :$products class="mt-4" />
            </section>
        @endif
    @endforeach
</x-layouts::storefront>
