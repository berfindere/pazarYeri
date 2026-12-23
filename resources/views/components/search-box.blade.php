{{-- Hata sayfalarında oturum olmayabildiği için Livewire yerine düz input ve küçük bir istek kullanılır. --}}
<div
    x-data="{
        term: @js(request()->string('q')->toString()),
        items: [],
        active: -1,
        async suggest() {
            const asked = this.term.trim()
            if (asked.length < 2) { this.items = []; return }
            const response = await fetch(@js(route('search.suggestions')) + '?q=' + encodeURIComponent(asked), { headers: { Accept: 'application/json' } }).catch(() => null)
            if (response?.ok && asked === this.term.trim()) { this.items = await response.json(); this.active = -1 }
        },
        move(step) { if (this.items.length) this.active = (this.active + step + this.items.length) % this.items.length },
        open(event) { if (this.active >= 0) { event.preventDefault(); window.location = this.items[this.active].url } },
    }"
    x-on:click.outside="items = []"
    x-on:keydown.escape="items = []"
    class="relative"
>
    <flux:icon.magnifying-glass variant="mini" class="pointer-events-none absolute inset-y-0 start-3 my-auto text-zinc-500" />
    <input
        name="q"
        type="search"
        value="{{ request()->string('q') }}"
        x-model="term"
        x-on:input.debounce.250ms="suggest()"
        x-on:keydown.arrow-down.prevent="move(1)"
        x-on:keydown.arrow-up.prevent="move(-1)"
        x-on:keydown.enter="open($event)"
        role="combobox"
        aria-autocomplete="list"
        aria-controls="search-suggestions"
        x-bind:aria-expanded="items.length > 0"
        x-bind:aria-activedescendant="active >= 0 ? 'suggestion-' + active : null"
        placeholder="Ürün veya marka ara"
        aria-label="Sitede ara"
        autocomplete="off"
        maxlength="100"
        class="h-10 w-full rounded-lg border border-zinc-300 bg-white ps-10 pe-3 text-sm outline-none placeholder:text-zinc-500 focus-visible:ring-2 focus-visible:ring-accent"
    />

    <ul id="search-suggestions" role="listbox" aria-label="Öneriler" x-show="items.length > 0" x-cloak class="absolute inset-x-0 top-full z-40 mt-1 overflow-hidden rounded-lg border border-zinc-200 bg-white py-1 shadow-lg">
        <template x-for="(item, index) in items" x-bind:key="item.url">
            <li role="option" x-bind:id="'suggestion-' + index" x-bind:aria-selected="active === index">
                <a x-bind:href="item.url" tabindex="-1" x-bind:class="active === index && 'bg-zinc-100'" class="flex items-center justify-between gap-4 px-4 py-2 text-sm hover:bg-zinc-100">
                    <span x-text="item.label"></span>
                    <span x-text="item.type" class="text-zinc-500"></span>
                </a>
            </li>
        </template>
    </ul>
</div>
