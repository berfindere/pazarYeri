<nav x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false" class="relative border-t border-zinc-200" aria-label="Kategoriler">
    <div class="mx-auto flex max-w-7xl items-center gap-6 px-4">
        <button
            type="button"
            x-on:click="open = ! open"
            x-bind:aria-expanded="open"
            aria-controls="mega-menu"
            class="flex cursor-pointer items-center gap-2 py-3 text-sm font-semibold text-zinc-900 hover:text-accent"
        >
            <flux:icon.bars-3 class="size-5" />
            Tüm kategoriler
        </button>

        <ul class="hidden items-center gap-6 text-sm text-zinc-700 lg:flex">
            @foreach ($categories as $category)
                <li><a href="{{ route('categories.show', $category) }}" class="py-3 hover:text-accent">{{ $category->name }}</a></li>
            @endforeach
        </ul>
    </div>

    <div id="mega-menu" x-show="open" x-cloak x-transition.opacity.duration.150ms class="absolute inset-x-0 top-full z-30 max-h-[70vh] overflow-y-auto border-y border-zinc-200 bg-white shadow-lg">
        <div class="mx-auto grid max-w-7xl gap-x-8 gap-y-6 px-4 py-6 sm:grid-cols-2 lg:grid-cols-5">
            @forelse ($categories as $category)
                <div>
                    <a href="{{ route('categories.show', $category) }}" class="font-semibold text-zinc-900 hover:text-accent">{{ $category->name }}</a>
                    <ul class="mt-2 space-y-1 text-sm text-zinc-600">
                        @foreach ($category->children as $child)
                            <li><a href="{{ route('categories.show', $child) }}" class="block py-1 hover:text-accent">{{ $child->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="text-sm text-zinc-600">Henüz kategori eklenmemiş.</p>
            @endforelse
        </div>
    </div>
</nav>
