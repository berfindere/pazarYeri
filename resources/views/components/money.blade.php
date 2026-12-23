@props(['amount'])
<span {{ $attributes->class('tabular-nums whitespace-nowrap') }}>{{ Number::format((float) $amount, precision: 2, locale: 'tr') }} TL</span>
