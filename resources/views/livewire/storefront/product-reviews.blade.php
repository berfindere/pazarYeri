<section id="yorumlar" class="mt-10 max-w-3xl scroll-mt-40">
    <h2 class="text-xl font-semibold">Değerlendirmeler</h2>

    @if ($this->reviewableItem)
        <form wire:submit="submit" class="mt-4 space-y-4 rounded-xl border border-zinc-200 bg-white p-5" data-test="review-form">
            <h3 class="font-semibold">Bu ürünü aldınız, nasıl buldunuz?</h3>

            <fieldset>
                <legend class="text-sm font-medium">Puanınız</legend>
                <div class="mt-1 flex" x-data>
                    @foreach (range(1, 5) as $star)
                        <label class="cursor-pointer p-1" x-bind:class="$wire.rating >= {{ $star }} ? 'text-amber-500' : 'text-zinc-300'">
                            <input type="radio" wire:model="rating" name="rating" value="{{ $star }}" class="peer sr-only">
                            <flux:icon.star variant="solid" class="size-8 rounded peer-focus-visible:ring-2 peer-focus-visible:ring-accent" />
                            <span class="sr-only">{{ $star }} yıldız</span>
                        </label>
                    @endforeach
                </div>
                @error('rating') <p role="alert" class="text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </fieldset>

            <flux:textarea wire:model="comment" label="Yorumunuz (isteğe bağlı)" rows="3" />
            <flux:button type="submit" variant="primary">Gönder</flux:button>
        </form>
    @endif

    <ul class="mt-4 divide-y divide-zinc-200">
        @forelse ($this->reviews as $review)
            <li wire:key="review-{{ $review->id }}" class="py-4">
                <div class="flex flex-wrap items-center gap-x-3 text-sm">
                    <span class="flex" role="img" aria-label="5 üzerinden {{ $review->rating }}">
                        @foreach (range(1, 5) as $star)
                            <flux:icon.star variant="micro" @class(['text-amber-500' => $star <= $review->rating, 'text-zinc-300' => $star > $review->rating]) />
                        @endforeach
                    </span>
                    <span class="font-medium">{{ $review->authorName() }}</span>
                    <span class="text-zinc-600">{{ $review->created_at->translatedFormat('j F Y') }}</span>
                </div>
                @if ($review->comment)
                    <p class="mt-2 text-zinc-700">{{ $review->comment }}</p>
                @endif
            </li>
        @empty
            <li class="py-4 text-zinc-600">Bu ürün henüz değerlendirilmemiş.</li>
        @endforelse
    </ul>

    <div class="mt-4">{{ $this->reviews->links() }}</div>
</section>
