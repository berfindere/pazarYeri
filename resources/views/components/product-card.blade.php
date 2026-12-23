@props(['product'])

@php($variant = $product->cheapestVariant())

<article class="group relative flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white hover:border-accent">
    <img src="{{ $product->getFirstMediaUrl('images', 'thumb') }}" alt="" width="400" height="400" loading="lazy" class="aspect-square w-full object-cover">

    <x-favorite-button :$product class="absolute end-2 top-2 z-10" />

    <div class="flex flex-1 flex-col gap-1 p-3 sm:p-4">
        @if ($product->brand)
            <p class="text-sm text-zinc-600">{{ $product->brand->name }}</p>
        @endif

        <h3 class="leading-snug font-medium">
            <a href="{{ route('products.show', $product) }}" class="after:absolute after:inset-0">{{ $product->name }}</a>
        </h3>

        <x-rating :average="$product->approved_reviews_avg" :count="$product->approved_reviews_count" />

        <p class="mt-auto flex flex-wrap items-baseline gap-x-2 pt-2">
            @if ($variant && $product->isInStock())
                <x-money :amount="$variant->currentPrice()" class="font-semibold text-accent" />
                @if ($variant->discount_price)
                    <s class="text-sm text-zinc-500"><x-money :amount="$variant->price" /></s>
                @endif
            @else
                <span class="text-sm text-zinc-600">Stokta yok</span>
            @endif
        </p>
    </div>
</article>
