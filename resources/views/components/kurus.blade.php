@props(['amount'])
<x-money :amount="\App\Support\Money::toDecimal($amount)" {{ $attributes }} />
