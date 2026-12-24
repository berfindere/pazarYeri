@auth
    @php($unread = auth()->user()->unreadNotifications()->count())
    <a href="{{ route('account.notifications') }}" class="flex h-10 items-center rounded-lg px-3 text-zinc-800 hover:bg-zinc-100" aria-label="Bildirimler{{ $unread ? " ({$unread} yeni)" : '' }}">
        <span class="relative">
            <flux:icon.bell variant="mini" />
            @if ($unread)
                <span class="absolute -end-2.5 -top-2.5 flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-red-600 px-1 text-xs font-semibold text-white tabular-nums">{{ min($unread, 99) }}</span>
            @endif
        </span>
    </a>
@endauth
