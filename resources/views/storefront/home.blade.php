<x-layouts::storefront>
    <section class="rounded-2xl bg-teal-800 px-6 py-12 text-white sm:px-12">
        <h1 class="max-w-xl text-3xl font-semibold text-balance sm:text-4xl">Farklı mağazalar, tek sepet</h1>
        <p class="mt-3 max-w-xl text-teal-50">Elektronikten giyime, onaylı satıcıların ürünlerini tek yerden alın.</p>
    </section>

    <section class="mt-10">
        <h2 class="text-xl font-semibold">Kategoriler</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach (\App\Models\Category::query()->roots()->withCount('children')->get() as $category)
                <a href="{{ route('categories.show', $category) }}" class="rounded-xl border border-zinc-200 bg-white p-5 hover:border-accent">
                    <span class="font-semibold">{{ $category->name }}</span>
                    <span class="mt-1 block text-sm text-zinc-600">{{ $category->children_count }} alt kategori</span>
                </a>
            @endforeach
        </div>
    </section>
</x-layouts::storefront>
