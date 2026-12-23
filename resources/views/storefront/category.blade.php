<x-layouts::storefront :title="$category->name">
    <flux:breadcrumbs>
        <flux:breadcrumbs.item :href="route('home')">Ana sayfa</flux:breadcrumbs.item>
        @if ($category->parent)
            <flux:breadcrumbs.item :href="route('categories.show', $category->parent)">{{ $category->parent->name }}</flux:breadcrumbs.item>
        @endif
        <flux:breadcrumbs.item>{{ $category->name }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <h1 class="mt-4 text-2xl font-semibold">{{ $category->name }}</h1>

    @if ($category->children->isNotEmpty())
        <ul class="mt-4 flex flex-wrap gap-2">
            @foreach ($category->children as $child)
                <li><flux:button size="sm" :href="route('categories.show', $child)">{{ $child->name }}</flux:button></li>
            @endforeach
        </ul>
    @endif

    <div class="mt-8">
        <x-empty-state title="Ürünler yakında burada">Bu kategorinin ürün listesi hazırlanıyor.</x-empty-state>
    </div>
</x-layouts::storefront>
