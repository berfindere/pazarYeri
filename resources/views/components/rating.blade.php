@props(['average', 'count'])

@if ($count > 0)
    <span {{ $attributes->class('inline-flex items-center gap-1 text-sm text-zinc-600') }}>
        <flux:icon.star variant="micro" class="text-amber-500" />
        <span class="sr-only">Ortalama puan</span>
        {{ Number::format((float) $average, precision: 1, locale: 'tr') }}
        <span>({{ $count }}<span class="sr-only"> değerlendirme</span>)</span>
    </span>
@endif
