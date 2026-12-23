@php($status = $this->seller?->status)

<section class="max-w-lg">
    <flux:heading size="xl" level="1">Satıcı başvurusu</flux:heading>

    @if ($status === \App\Enums\SellerStatus::Approved)
        <flux:callout variant="success" icon="check-circle" class="mt-6" heading="Mağazanız onaylı">
            <x-slot name="actions"><flux:button :href="route('seller.dashboard')">Satıcı paneline git</flux:button></x-slot>
        </flux:callout>
    @elseif ($status === \App\Enums\SellerStatus::Pending)
        <flux:callout icon="clock" class="mt-6" heading="Başvurunuz inceleniyor">
            <flux:callout.text>"{{ $this->seller->store_name }}" mağazası onaylandığında satıcı paneliniz açılacak.</flux:callout.text>
        </flux:callout>
    @else
        @if ($status === \App\Enums\SellerStatus::Rejected)
            <flux:callout variant="danger" icon="exclamation-triangle" class="mt-6" heading="Başvurunuz reddedildi">
                <flux:callout.text>Bilgilerinizi düzeltip yeniden gönderebilirsiniz.</flux:callout.text>
            </flux:callout>
        @else
            <flux:subheading>Mağaza bilgilerinizi gönderin, onaylandığında ürün eklemeye başlayın.</flux:subheading>
        @endif

        <form wire:submit="submit" class="mt-6 space-y-6">
            <flux:input wire:model="store_name" label="Mağaza adı" />
            <flux:input wire:model="tax_number" label="Vergi numarası" inputmode="numeric" maxlength="11" />
            <flux:input wire:model="iban" label="IBAN" placeholder="TR00 0000 0000 0000 0000 0000 00" description="Satış kazancınız bu hesaba aktarılır." />
            <flux:button type="submit" variant="primary">Başvuruyu gönder</flux:button>
        </form>
    @endif
</section>
