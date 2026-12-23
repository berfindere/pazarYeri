@php($status = $attempt->status)

<x-layouts::storefront title="Ödeme sonucu">
    <div class="mx-auto max-w-xl">
        @if ($status === \App\Enums\CheckoutStatus::Pending)
            <x-empty-state title="Ödemeniz kontrol ediliyor">Sonuç birkaç dakika içinde kesinleşir. Lütfen tekrar ödeme yapmayın; onaylanınca siparişiniz "Siparişlerim" sayfasında görünür.</x-empty-state>
        @elseif ($status === \App\Enums\CheckoutStatus::Refunded)
            <x-empty-state title="Sipariş oluşturulamadı, ödemeniz iade edildi">{{ $attempt->error }} Tutarın kartınıza yansıması bankanıza göre birkaç gün sürebilir.</x-empty-state>
        @elseif ($status === \App\Enums\CheckoutStatus::RefundFailed)
            <x-empty-state title="Sipariş oluşturulamadı">{{ $attempt->error }} Ödemenizin iadesi ekibimiz tarafından yapılacak.</x-empty-state>
        @else
            <x-empty-state title="Ödeme alınamadı">{{ $attempt->error }} Kartınızdan para çekilmedi, sepetiniz duruyor.</x-empty-state>
        @endif

        <div class="mt-6 flex justify-center gap-3">
            @if ($status === \App\Enums\CheckoutStatus::Failed)
                <flux:button variant="primary" :href="route('checkout')">Tekrar dene</flux:button>
            @endif
            <flux:button :href="$status === \App\Enums\CheckoutStatus::Pending ? route('account.orders') : route('cart')">
                {{ $status === \App\Enums\CheckoutStatus::Pending ? 'Siparişlerim' : 'Sepete dön' }}
            </flux:button>
        </div>
    </div>
</x-layouts::storefront>
