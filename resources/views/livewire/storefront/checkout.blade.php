<div>
    <h1 class="text-2xl font-semibold">Ödeme</h1>

    <form wire:submit="pay" class="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            <fieldset class="rounded-xl border border-zinc-200 bg-white p-5">
                <legend class="sr-only">Teslimat adresi</legend>
                <div class="flex items-center justify-between gap-4">
                    <h2 class="font-semibold">Teslimat adresi</h2>
                    <flux:button size="sm" :href="route('account.addresses')">Adresleri yönet</flux:button>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @forelse ($this->addresses as $address)
                        <label wire:key="address-{{ $address->id }}" class="flex cursor-pointer gap-3 rounded-lg border border-zinc-300 p-4 has-checked:border-accent has-checked:bg-green-50">
                            <input type="radio" wire:model="addressId" name="address" value="{{ $address->id }}" class="mt-1 accent-green-700">
                            <span class="text-sm">
                                <span class="font-semibold">{{ $address->title }}</span>
                                <span class="block text-zinc-700">{{ $address->full_address }}</span>
                                <span class="block text-zinc-700">{{ $address->district }} / {{ $address->city }}</span>
                            </span>
                        </label>
                    @empty
                        <p class="text-sm text-zinc-600 sm:col-span-2">Kayıtlı adresiniz yok. Önce "Adresleri yönet" ile bir adres ekleyin.</p>
                    @endforelse
                </div>
                <flux:error name="addressId" />
            </fieldset>

            <section class="rounded-xl border border-zinc-200 bg-white p-5">
                <h2 class="font-semibold">Ürünler</h2>
                <ul class="mt-3 divide-y divide-zinc-200">
                    @foreach ($this->summary->items as $item)
                        <li wire:key="item-{{ $item->id }}" class="flex justify-between gap-4 py-3 text-sm">
                            <span>
                                {{ $item->variant->product->name }} x {{ $item->quantity }}
                                <span class="block text-zinc-600">{{ $item->variant->label() }}</span>
                            </span>
                            <x-kurus :amount="\App\Support\Money::toKurus($item->variant->currentPrice()) * $item->quantity" />
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <aside class="rounded-xl border border-zinc-200 bg-white p-5 lg:sticky lg:top-40" aria-label="Sipariş özeti">
            <h2 class="mb-4 font-semibold">Sipariş özeti</h2>
            @php($totals = $this->summary->totals)
            <x-order-totals
                :subtotal="\App\Support\Money::toDecimal($totals->subtotal)"
                :shipping="\App\Support\Money::toDecimal($totals->shipping)"
                :discount="\App\Support\Money::toDecimal($totals->discount)"
                :total="\App\Support\Money::toDecimal($totals->total)"
            />

            <div class="mt-5">
                <flux:field variant="inline">
                    <flux:checkbox wire:model="acceptsContract" />
                    <flux:label>Mesafeli satış sözleşmesini okudum, onaylıyorum</flux:label>
                    <flux:error name="acceptsContract" />
                </flux:field>
                <a href="{{ route('contract') }}" target="_blank" class="mt-2 inline-block text-sm text-accent underline underline-offset-4">Sözleşmeyi oku</a>
            </div>

            @foreach (['cart', 'payment'] as $key)
                @error($key) <p role="alert" class="mt-4 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            @endforeach

            <flux:button type="submit" variant="primary" icon="lock-closed" class="mt-5 w-full">Öde</flux:button>
            <p class="mt-2 text-center text-sm text-zinc-600">Kart bilgilerinizi bir sonraki adımda güvenli ödeme sayfasında girersiniz.</p>
        </aside>
    </form>
</div>
