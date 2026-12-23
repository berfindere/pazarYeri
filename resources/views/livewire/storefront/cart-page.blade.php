@php($totals = $this->summary->totals)

<div>
    <h1 class="text-2xl font-semibold">Sepetim</h1>

    @if ($reducedProducts !== [])
        <flux:callout icon="information-circle" class="mt-4" heading="Stok azaldığı için adedi düşürüldü: {{ implode(', ', $reducedProducts) }}" />
    @endif

    @if ($this->summary->isEmpty())
        <div class="mt-6">
            <x-empty-state title="Sepetiniz boş">Beğendiğiniz ürünleri ekleyin, burada görünsün.</x-empty-state>
            <div class="mt-6 text-center"><flux:button variant="primary" :href="route('search')">Ürünlere göz at</flux:button></div>
        </div>
    @else
        <div class="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_22rem]">
            <div class="space-y-6">
                @foreach ($this->summary->itemsBySeller() as $sellerId => $items)
                    @php($seller = $items->first()->variant->product->seller)
                    <section wire:key="seller-{{ $sellerId }}" class="rounded-xl border border-zinc-200 bg-white" aria-label="{{ $seller->store_name }} ürünleri">
                        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 px-4 py-3 text-sm">
                            <p>Satıcı: <a href="{{ route('stores.show', $seller) }}" class="font-medium text-accent underline underline-offset-4">{{ $seller->store_name }}</a></p>
                            <p class="text-zinc-600">
                                @if ($totals->sellerShipping[$sellerId] === 0)
                                    Kargo ücretsiz
                                @else
                                    Kargo: <x-kurus :amount="$totals->sellerShipping[$sellerId]" />
                                @endif
                            </p>
                        </header>

                        <ul class="divide-y divide-zinc-200">
                            @foreach ($items as $item)
                                @php($variant = $item->variant)
                                <li wire:key="item-{{ $item->id }}" class="grid grid-cols-[5rem_1fr] gap-4 p-4 sm:grid-cols-[5rem_1fr_auto_7rem_auto] sm:items-center">
                                    <img src="{{ $variant->product->getFirstMediaUrl('images', 'thumb') }}" alt="" class="size-20 rounded-lg object-cover">
                                    <div>
                                        <a href="{{ route('products.show', $variant->product) }}" class="font-medium hover:text-accent">{{ $variant->product->name }}</a>
                                        <p class="text-sm text-zinc-600">{{ $variant->label() }}</p>
                                        <p class="text-sm text-zinc-600"><x-money :amount="$variant->currentPrice()" /></p>
                                        @error("item.{$item->id}") <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="flex items-center max-sm:col-start-2" role="group" aria-label="{{ $variant->product->name }} adedi">
                                        <flux:button size="sm" icon="minus" wire:click="setQuantity({{ $item->id }}, {{ $item->quantity - 1 }})" aria-label="Azalt" />
                                        <span class="w-10 text-center tabular-nums" data-test="quantity">{{ $item->quantity }}</span>
                                        <flux:button size="sm" icon="plus" wire:click="setQuantity({{ $item->id }}, {{ $item->quantity + 1 }})" aria-label="Artır" />
                                    </div>
                                    <x-kurus :amount="\App\Support\Money::toKurus($variant->currentPrice()) * $item->quantity" class="font-semibold max-sm:col-start-2 sm:text-end" />
                                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="remove({{ $item->id }})" aria-label="{{ $variant->product->name }} ürününü sepetten çıkar" class="max-sm:col-start-2 max-sm:justify-self-start" />
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach

                @if ($this->summary->unavailable->isNotEmpty())
                    <section class="rounded-xl border border-zinc-200 bg-white" aria-label="Satın alınamayan ürünler">
                        <h2 class="border-b border-zinc-200 px-4 py-3 text-sm font-medium">Artık satın alınamıyor</h2>
                        <ul class="divide-y divide-zinc-200">
                            @foreach ($this->summary->unavailable as $item)
                                <li wire:key="item-{{ $item->id }}" class="flex items-center justify-between gap-4 p-4 text-zinc-600">
                                    <span>{{ $item->variant->product?->name ?? 'Silinmiş ürün' }}{{ $item->variant->product && $item->variant->stock === 0 ? ' (tükendi)' : '' }}</span>
                                    <flux:button size="sm" variant="ghost" wire:click="remove({{ $item->id }})">Çıkar</flux:button>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            <aside class="rounded-xl border border-zinc-200 bg-white p-5 lg:sticky lg:top-40" aria-label="Sepet özeti">
                @if ($this->summary->coupon)
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm">Kupon: <span class="font-semibold">{{ $this->summary->coupon->code }}</span></p>
                        <flux:button size="sm" variant="ghost" wire:click="removeCoupon">Kaldır</flux:button>
                    </div>
                    @if ($this->summary->couponError)
                        <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $this->summary->couponError }}</p>
                    @endif
                @else
                    <form wire:submit="applyCoupon">
                        <flux:field>
                            <flux:label>Kupon kodu</flux:label>
                            <div class="flex gap-2">
                                <flux:input wire:model="couponCode" autocomplete="off" />
                                <flux:button type="submit">Uygula</flux:button>
                            </div>
                            <flux:error name="couponCode" />
                        </flux:field>
                    </form>
                @endif

                <dl class="mt-5 space-y-2 border-t border-zinc-200 pt-5 text-sm">
                    <div class="flex justify-between"><dt>Ara toplam</dt><dd><x-kurus :amount="$totals->subtotal" data-test="subtotal" /></dd></div>
                    <div class="flex justify-between"><dt>Kargo</dt><dd><x-kurus :amount="$totals->shipping" data-test="shipping" /></dd></div>
                    @if ($totals->discount > 0)
                        <div class="flex justify-between text-teal-700"><dt>Kupon indirimi</dt><dd>-<x-kurus :amount="$totals->discount" data-test="discount" /></dd></div>
                    @endif
                    <div class="flex justify-between border-t border-zinc-200 pt-3 text-lg font-semibold"><dt>Toplam</dt><dd><x-kurus :amount="$totals->total" data-test="total" /></dd></div>
                </dl>

                <flux:button variant="primary" class="mt-5 w-full" disabled>Ödemeye geç</flux:button>
                <p class="mt-2 text-center text-sm text-zinc-600">Ödeme adımı yakında açılıyor.</p>
            </aside>
        </div>
    @endif
</div>
