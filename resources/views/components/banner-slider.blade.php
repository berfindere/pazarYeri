@props(['banners'])

<section
    x-data="{
        active: 0,
        count: {{ $banners->count() }},
        timer: null,
        go(index) { this.active = (index + this.count) % this.count },
        play() {
            if (this.count > 1 && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                this.timer = setInterval(() => this.go(this.active + 1), 6000)
            }
        },
        pause() { clearInterval(this.timer) },
    }"
    x-init="play()"
    x-on:mouseenter="pause()"
    x-on:mouseleave="play()"
    x-on:focusin="pause()"
    aria-label="Kampanyalar"
    class="relative overflow-hidden rounded-2xl bg-green-900"
>
    <div class="grid">
        @foreach ($banners as $banner)
            <a
                href="{{ $banner->url ?? route('home') }}"
                x-show="active === {{ $loop->index }}"
                x-transition.opacity.duration.400ms
                @if (! $loop->first) x-cloak @endif
                class="relative col-start-1 row-start-1 block h-52 sm:h-80"
            >
                <img src="{{ $banner->imageUrl() }}" alt="" class="absolute inset-0 size-full object-cover object-right">
                <span class="absolute inset-0 bg-linear-to-r from-black/60 to-transparent"></span>
                <span class="absolute inset-y-0 start-0 flex max-w-[75%] items-center px-6 text-2xl font-semibold text-balance text-white sm:max-w-[50%] sm:px-12 sm:text-4xl">{{ $banner->title }}</span>
            </a>
        @endforeach
    </div>

    @if ($banners->count() > 1)
        <div class="absolute start-4 bottom-2 flex sm:start-10">
            @foreach ($banners as $banner)
                <button type="button" x-on:click="go({{ $loop->index }})" x-bind:aria-current="active === {{ $loop->index }}" aria-label="{{ $loop->iteration }}. kampanya: {{ $banner->title }}" class="group cursor-pointer p-2">
                    <span class="block h-2 w-6 rounded-full bg-white/50 group-hover:bg-white group-aria-[current=true]:bg-white"></span>
                </button>
            @endforeach
        </div>
    @endif
</section>
