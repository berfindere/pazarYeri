<x-layouts::app title="Bildirimler">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Bildirimler</flux:heading>
        @if ($notifications->contains(fn ($notification) => $notification->unread()))
            <form method="POST" action="{{ route('account.notifications.read') }}">
                @csrf
                <flux:button type="submit" size="sm">Tümünü okundu yap</flux:button>
            </form>
        @endif
    </div>

    <ul class="mt-6 max-w-3xl divide-y divide-zinc-200 rounded-xl border border-zinc-200">
        @forelse ($notifications as $notification)
            <li>
                <a href="{{ route('account.notifications.open', $notification->id) }}" @class(['block p-4 hover:bg-zinc-50', 'bg-green-50' => $notification->unread()])>
                    <span class="flex flex-wrap items-baseline justify-between gap-x-4">
                        <span class="font-medium">{{ $notification->data['title'] }}@if ($notification->unread())<span class="sr-only"> (yeni)</span>@endif</span>
                        <span class="text-sm text-zinc-600">{{ $notification->created_at->diffForHumans() }}</span>
                    </span>
                    <span class="mt-1 block text-sm text-zinc-700">{{ $notification->data['body'] }}</span>
                </a>
            </li>
        @empty
            <li class="p-8 text-center text-sm text-zinc-600">Bildiriminiz yok. Siparişlerinizdeki gelişmeler burada görünür.</li>
        @endforelse
    </ul>

    <div class="mt-8">{{ $notifications->links() }}</div>
</x-layouts::app>
