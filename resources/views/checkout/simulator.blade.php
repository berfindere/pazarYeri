<x-layouts::storefront title="Deneme ödemesi">
    <div class="mx-auto max-w-md rounded-xl border border-zinc-200 bg-white p-6">
        <flux:badge color="amber">Deneme ekranı, para çekilmez</flux:badge>
        <h1 class="mt-4 text-xl font-semibold">Ödenecek tutar: <x-money :amount="$attempt->total" /></h1>
        <p class="mt-2 text-sm text-zinc-600">Gerçek sitede burada iyzico'nun kart formu açılır. Denemek istediğiniz sonucu seçin.</p>

        <form method="POST" class="mt-6 grid gap-3">
            @csrf
            <input type="hidden" name="token" value="{{ $attempt->provider_token }}">
            <flux:button type="submit" name="approved" value="1" variant="primary">Ödemeyi onayla</flux:button>
            <flux:button type="submit" name="approved" value="0">Ödemeyi reddet</flux:button>
        </form>
    </div>
</x-layouts::storefront>
