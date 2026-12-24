@props(['subtotal', 'shipping', 'discount', 'total'])

<dl {{ $attributes->class('space-y-2 text-sm') }}>
    <div class="flex justify-between"><dt>Ara toplam</dt><dd><x-money :amount="$subtotal" /></dd></div>
    <div class="flex justify-between"><dt>Kargo</dt><dd><x-money :amount="$shipping" /></dd></div>
    @if ((float) $discount > 0)
        <div class="flex justify-between text-green-700"><dt>Kupon indirimi</dt><dd>-<x-money :amount="$discount" /></dd></div>
    @endif
    <div class="flex justify-between border-t border-zinc-200 pt-3 text-lg font-semibold"><dt>Toplam</dt><dd><x-money :amount="$total" data-test="total" /></dd></div>
</dl>
