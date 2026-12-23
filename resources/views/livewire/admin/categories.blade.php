<section>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">Kategoriler</flux:heading>
            <flux:subheading>Sitedeki kategori menüsü bu listeden oluşur.</flux:subheading>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="create">Yeni kategori</flux:button>
    </div>

    @error('delete')
        <flux:callout variant="danger" icon="exclamation-triangle" class="mt-6" :heading="$message" />
    @enderror

    <flux:table class="mt-6">
        <flux:table.columns>
            <flux:table.column>Ad</flux:table.column>
            <flux:table.column>Adres</flux:table.column>
            <flux:table.column align="end">Komisyon</flux:table.column>
            <flux:table.column align="end">Sıra</flux:table.column>
            <flux:table.column align="end">Ürün</flux:table.column>
            <flux:table.column><span class="sr-only">İşlemler</span></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->categories as $root)
                @foreach (collect([$root])->concat($root->children) as $category)
                    <flux:table.row :key="$category->id">
                        <flux:table.cell :variant="$category->parent_id ? null : 'strong'">
                            <span @class(['ps-6' => $category->parent_id])>{{ $category->name }}</span>
                        </flux:table.cell>
                        <flux:table.cell>/kategori/{{ $category->slug }}</flux:table.cell>
                        <flux:table.cell align="end" class="tabular-nums">%{{ Number::format((float) $category->commission_rate, maxPrecision: 2, locale: 'tr') }}</flux:table.cell>
                        <flux:table.cell align="end" class="tabular-nums">{{ $category->sort }}</flux:table.cell>
                        <flux:table.cell align="end" class="tabular-nums">{{ $category->products_count }}</flux:table.cell>
                        <flux:table.cell align="end">
                            @if (! $category->parent_id)
                                <flux:button size="sm" variant="ghost" icon="plus" wire:click="create({{ $category->id }})" aria-label="{{ $category->name }} altına kategori ekle" />
                            @endif
                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $category->id }})" aria-label="{{ $category->name }} kategorisini düzenle" />
                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $category->id }})" wire:confirm="Bu kategori silinsin mi?" aria-label="{{ $category->name }} kategorisini sil" />
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6">Henüz kategori yok.</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="category-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg">{{ $form->id ? 'Kategoriyi düzenle' : 'Yeni kategori' }}</flux:heading>

            <flux:input wire:model="form.name" label="Ad" />
            <flux:input wire:model="form.slug" label="Adres (slug)" description="Boş bırakırsanız addan oluşturulur." placeholder="ornek-kategori" />

            <flux:select wire:model="form.parent_id" label="Üst kategori">
                <flux:select.option value="">Yok (ana kategori)</flux:select.option>
                @foreach ($this->categories as $root)
                    @if ($root->id !== $form->id)
                        <flux:select.option :value="$root->id">{{ $root->name }}</flux:select.option>
                    @endif
                @endforeach
            </flux:select>

            <div class="grid gap-6 sm:grid-cols-2">
                <flux:input wire:model="form.commission_rate" label="Komisyon oranı (%)" inputmode="decimal" />
                <flux:input wire:model="form.sort" label="Sıra" type="number" min="0" />
            </div>

            <div class="flex justify-end gap-3">
                <flux:modal.close><flux:button variant="ghost">Vazgeç</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Kaydet</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
