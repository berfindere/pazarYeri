<div>
    @if ($item->returnRequest)
        <span class="text-sm text-zinc-700">İade talebi: {{ $item->returnRequest->status->label() }}</span>
    @elseif (auth()->user()->can('requestReturn', $item))
        <flux:modal.trigger :name="'return-'.$item->id">
            <flux:button size="xs">İade et</flux:button>
        </flux:modal.trigger>

        <flux:modal :name="'return-'.$item->id" class="w-full max-w-lg">
            <form wire:submit="submit" class="space-y-6">
                <flux:heading size="lg">İade talebi</flux:heading>
                <flux:text>{{ $item->product_name }}. Satıcı onaylarsa ürün tutarı kartınıza geri ödenir.</flux:text>
                <flux:textarea wire:model="reason" label="İade nedeni" rows="4" />
                <div class="flex justify-end gap-3">
                    <flux:modal.close><flux:button variant="ghost">Vazgeç</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Talebi gönder</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
