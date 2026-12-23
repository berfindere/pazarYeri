<x-layouts::storefront title="Bu sayfaya erişim yetkiniz yok">
    <x-empty-state title="Bu sayfaya erişim yetkiniz yok">{{ $exception instanceof \Spatie\Permission\Exceptions\UnauthorizedException || blank($exception->getMessage()) || $exception->getMessage() === 'This action is unauthorized.' ? 'Farklı bir hesapla giriş yapmanız gerekebilir.' : $exception->getMessage() }}</x-empty-state>
    <div class="mt-6 text-center">
        <flux:button :href="route('home')" variant="primary">Ana sayfaya dön</flux:button>
    </div>
</x-layouts::storefront>
