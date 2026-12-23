<x-layouts::app title="Hesabım">
    <flux:heading size="xl" level="1">Merhaba, {{ auth()->user()->name }}</flux:heading>
    <flux:subheading>{{ auth()->user()->email }}</flux:subheading>

    <div class="mt-6 flex flex-wrap gap-3">
        <flux:button :href="route('home')" variant="primary">Alışverişe başla</flux:button>
        <flux:button :href="route('account.orders')" wire:navigate>Siparişlerim</flux:button>
        <flux:button :href="route('cart')">Sepetim</flux:button>
        <flux:button :href="route('account.favorites')" wire:navigate>Favorilerim</flux:button>
        <flux:button :href="route('account.addresses')" wire:navigate>Adreslerim</flux:button>
        <flux:button :href="route('profile.edit')">Bilgilerimi düzenle</flux:button>
    </div>
</x-layouts::app>
