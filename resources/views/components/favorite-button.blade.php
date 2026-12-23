@props(['product'])
@inject('favorites', \App\Services\FavoriteService::class)

@auth
    <button
        type="button"
        x-data="{
            on: @js($favorites->isFavorite($product)),
            busy: false,
            async toggle() {
                if (this.busy) return
                this.busy = true
                const response = await fetch(@js(route('favorites.toggle', $product)), {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                }).catch(() => null)
                if (response?.ok) this.on = (await response.json()).favorite
                this.busy = false
            },
        }"
        x-on:click="toggle()"
        x-bind:aria-pressed="on"
        aria-label="{{ $product->name }} favorilerimde"
        {{ $attributes->class('flex size-10 cursor-pointer items-center justify-center rounded-full bg-white text-zinc-600 shadow-sm hover:text-red-600 aria-[pressed=true]:text-red-600') }}
    >
        <flux:icon.heart class="size-5" x-bind:class="on && 'fill-current'" />
    </button>
@else
    <a href="{{ route('login') }}" aria-label="{{ $product->name }} ürününü favorilere eklemek için giriş yapın" {{ $attributes->class('flex size-10 items-center justify-center rounded-full bg-white text-zinc-600 shadow-sm hover:text-red-600') }}>
        <flux:icon.heart class="size-5" />
    </a>
@endauth
