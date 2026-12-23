<x-layouts::app title="Yönetim paneli">
    <flux:heading size="xl" level="1">Yönetim paneli</flux:heading>

    <dl class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ($stats as $label => $value)
            <div class="rounded-xl border border-zinc-200 p-4">
                <dt class="text-sm text-zinc-600">{{ $label }}</dt>
                <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
</x-layouts::app>
