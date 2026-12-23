<x-layouts::storefront title="Sayfa bulunamadı">
    <x-empty-state title="Sayfa bulunamadı">Aradığınız sayfa kaldırılmış veya adresi değişmiş olabilir.</x-empty-state>
    <div class="mt-6 text-center">
        <flux:button :href="route('home')" variant="primary">Ana sayfaya dön</flux:button>
    </div>
</x-layouts::storefront>
