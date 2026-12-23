@props(['title'])

<div class="rounded-xl border border-dashed border-zinc-300 bg-white px-6 py-12 text-center">
    <flux:heading size="lg">{{ $title }}</flux:heading>
    <flux:text class="mx-auto mt-2 max-w-md">{{ $slot }}</flux:text>
</div>
