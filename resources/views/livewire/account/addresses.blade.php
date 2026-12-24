<section>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Adreslerim</flux:heading>
        <flux:button variant="primary" icon="plus" wire:click="create">Yeni adres</flux:button>
    </div>

    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($this->addresses as $address)
            <article wire:key="address-{{ $address->id }}" class="flex flex-col rounded-xl border border-zinc-200 p-5">
                <div class="flex items-center gap-2">
                    <h2 class="font-semibold">{{ $address->title }}</h2>
                    @if ($address->is_default)
                        <flux:badge size="sm" color="green">Varsayılan</flux:badge>
                    @endif
                </div>
                <p class="mt-2 text-sm text-zinc-700">{{ $address->full_address }}</p>
                <p class="text-sm text-zinc-700">{{ $address->district }} / {{ $address->city }}</p>
                <div class="mt-auto flex flex-wrap gap-2 pt-4">
                    <flux:button size="sm" wire:click="edit({{ $address->id }})">Düzenle</flux:button>
                    @unless ($address->is_default)
                        <flux:button size="sm" wire:click="makeDefault({{ $address->id }})">Varsayılan yap</flux:button>
                    @endunless
                    <flux:button size="sm" variant="ghost" wire:click="delete({{ $address->id }})" wire:confirm="Bu adres silinsin mi?">Sil</flux:button>
                </div>
            </article>
        @empty
            <div class="md:col-span-2 xl:col-span-3">
                <x-empty-state title="Kayıtlı adresiniz yok">Siparişlerinizin gönderileceği adresi ekleyin.</x-empty-state>
            </div>
        @endforelse
    </div>

    <flux:modal name="address-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg">{{ $form->id ? 'Adresi düzenle' : 'Yeni adres' }}</flux:heading>

            <flux:input wire:model="form.title" label="Adres başlığı" placeholder="Ev, iş..." />

            <div class="grid gap-6 sm:grid-cols-2">
                <flux:select wire:model.live="form.city" label="İl">
                    <flux:select.option value="">İl seçin</flux:select.option>
                    @foreach (\App\Support\TurkeyLocations::cities() as $city)
                        <flux:select.option :value="$city">{{ $city }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model="form.district" wire:key="districts-{{ $form->city }}" label="İlçe" :disabled="$form->city === ''">
                    <flux:select.option value="">İlçe seçin</flux:select.option>
                    @foreach (\App\Support\TurkeyLocations::districts($form->city) as $district)
                        <flux:select.option :value="$district">{{ $district }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:textarea wire:model="form.full_address" label="Açık adres" placeholder="Mahalle, sokak, bina ve daire no" rows="3" />
            <flux:checkbox wire:model="form.is_default" label="Varsayılan adresim olsun" />

            <div class="flex justify-end gap-3">
                <flux:modal.close><flux:button variant="ghost">Vazgeç</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Kaydet</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
