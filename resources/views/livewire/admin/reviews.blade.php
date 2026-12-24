<section>
    <flux:heading size="xl" level="1">Yorumlar</flux:heading>
    <flux:subheading>Yorumlar siz onayladıktan sonra ürün sayfasında görünür.</flux:subheading>

    <div class="mt-6 max-w-4xl space-y-4">
        @forelse ($this->reviews as $review)
            <article wire:key="review-{{ $review->id }}" class="flex flex-wrap items-start justify-between gap-4 rounded-xl border border-zinc-200 p-5">
                <div class="max-w-xl">
                    <h2 class="font-semibold">{{ $review->product?->name ?? 'Silinmiş ürün' }}</h2>
                    <p class="text-sm text-zinc-600">{{ $review->user->name }}, 5 üzerinden {{ $review->rating }}</p>
                    <p class="mt-2 text-sm">{{ $review->comment ?? 'Yorum yazılmamış.' }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @if ($review->is_approved)
                        <flux:badge size="sm" color="green">Yayında</flux:badge>
                    @else
                        <flux:button size="sm" variant="primary" wire:click="approve({{ $review->id }})">Yayınla</flux:button>
                    @endif
                    <flux:button size="sm" variant="ghost" wire:click="delete({{ $review->id }})" wire:confirm="Yorum silinsin mi?">Sil</flux:button>
                </div>
            </article>
        @empty
            <x-empty-state title="Yorum yok">Müşteriler ürünleri değerlendirdiğinde burada görünür.</x-empty-state>
        @endforelse
    </div>

    <div class="mt-8">{{ $this->reviews->links() }}</div>
</section>
