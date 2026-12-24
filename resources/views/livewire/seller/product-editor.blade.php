<section class="max-w-4xl">
    <flux:heading size="xl" level="1">{{ $product ? 'Ürünü düzenle' : 'Yeni ürün' }}</flux:heading>

    <form wire:submit="save" class="mt-6 space-y-8">
        <div class="grid gap-6 sm:grid-cols-2">
            <flux:input wire:model="form.name" label="Ürün adı" class="sm:col-span-2" />

            <flux:select wire:model="form.category_id" label="Kategori" placeholder="Kategori seçin">
                @foreach ($categories as $root)
                    <flux:select.option :value="$root->id">{{ $root->name }}</flux:select.option>
                    @foreach ($root->children as $child)
                        <flux:select.option :value="$child->id">{{ $root->name }} › {{ $child->name }}</flux:select.option>
                    @endforeach
                @endforeach
            </flux:select>

            <flux:select wire:model="form.brand_id" label="Marka">
                <flux:select.option value="">Markasız</flux:select.option>
                @foreach ($brands as $brand)
                    <flux:select.option :value="$brand->id">{{ $brand->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <flux:textarea wire:model="form.description" label="Açıklama" rows="5" />

        <fieldset>
            <legend class="text-lg font-semibold">Varyantlar</legend>
            <flux:text>Her renk ve beden için bir satır ekleyin. Ürün tek çeşitse renk ve bedeni boş bırakın.</flux:text>
            @if ($errors->has('form.variants'))
                <p role="alert" class="mt-2 text-sm font-medium text-red-600">{{ $errors->get('form.variants')[0] }}</p>
            @endif

            <div class="mt-4 space-y-4">
                @foreach ($form->variants as $index => $variant)
                    <div wire:key="variant-row-{{ $variant['id'] ?: 'yeni-'.$index }}" class="grid grid-cols-2 items-start gap-3 rounded-xl border border-zinc-200 p-4 sm:grid-cols-[1fr_1fr_1fr_1fr_6rem_auto]">
                        <flux:input wire:model="form.variants.{{ $index }}.color" label="Renk" />
                        <flux:input wire:model="form.variants.{{ $index }}.size" label="Beden" />
                        <flux:input wire:model="form.variants.{{ $index }}.price" label="Fiyat (TL)" inputmode="decimal" />
                        <flux:input wire:model="form.variants.{{ $index }}.discount_price" label="İndirimli" inputmode="decimal" />
                        <flux:input wire:model="form.variants.{{ $index }}.stock" label="Stok" type="number" min="0" />
                        <flux:button variant="ghost" icon="trash" wire:click="removeVariant({{ $index }})" aria-label="{{ $index + 1 }}. varyantı kaldır" class="self-end" />
                    </div>
                @endforeach
            </div>

            <flux:button size="sm" icon="plus" wire:click="addVariant" class="mt-4">Varyant ekle</flux:button>
        </fieldset>

        <fieldset>
            <legend class="text-lg font-semibold">Görseller</legend>
            <flux:input type="file" wire:model="images" multiple accept="image/jpeg,image/png,image/webp" description="JPG, PNG veya WebP. Her biri en fazla 2 MB, toplam 8 görsel." class="mt-2" />
            <flux:error name="images" />
            <flux:error name="images.*" />

            <ul class="mt-4 flex flex-wrap gap-3">
                @foreach ($product?->getMedia('images') ?? [] as $image)
                    <li wire:key="media-{{ $image->id }}" class="relative">
                        <img src="{{ $image->hasGeneratedConversion('thumb') ? $image->getUrl('thumb') : $image->getUrl() }}" alt="{{ $loop->iteration }}. ürün görseli" class="size-28 rounded-lg border border-zinc-200 object-cover">
                        <flux:button size="xs" icon="x-mark" wire:click="deleteImage({{ $image->id }})" wire:confirm="Bu görsel silinsin mi?" aria-label="{{ $loop->iteration }}. görseli sil" class="absolute! end-1 top-1" />
                    </li>
                @endforeach
                @foreach ($images as $index => $upload)
                    @if ($upload->isPreviewable())
                        <li wire:key="upload-{{ $upload->getFilename() }}" class="relative">
                            <img src="{{ $upload->temporaryUrl() }}" alt="Yeni görsel" class="size-28 rounded-lg border-2 border-dashed border-accent object-cover">
                            <flux:button size="xs" icon="x-mark" wire:click="removeUpload({{ $index }})" aria-label="Yeni görseli kaldır" class="absolute! end-1 top-1" />
                        </li>
                    @endif
                @endforeach
            </ul>
        </fieldset>

        <flux:switch wire:model="form.is_active" label="Satışta" description="Kapalıyken ürün sitede görünmez." align="left" />

        <div class="flex gap-3">
            <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="images,save">Kaydet</flux:button>
            <flux:button variant="ghost" :href="route('seller.products')" wire:navigate>Vazgeç</flux:button>
        </div>
    </form>
</section>
