@props(['variant'])

{{-- İndirimli fiyat kırmızıdır; normal fiyat yazı rengindedir. --}}
<x-money :amount="$variant->currentPrice()" {{ $attributes->class(['font-semibold', 'text-sale' => $variant->discount_price !== null]) }} />
