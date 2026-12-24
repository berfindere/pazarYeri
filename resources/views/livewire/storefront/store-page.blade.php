<div>
    <header class="flex items-center gap-4 rounded-2xl border border-zinc-200 bg-white p-5">
        <span class="flex size-14 shrink-0 items-center justify-center rounded-xl bg-green-50 text-accent"><flux:icon.building-storefront class="size-8" /></span>
        <div>
            <h1 class="text-2xl font-semibold">{{ $seller->store_name }}</h1>
            <p class="text-sm text-zinc-600">{{ $seller->created_at->translatedFormat('F Y') }} tarihinden beri satıcı</p>
        </div>
    </header>

    @include('livewire.storefront.partials.product-browser')
</div>
