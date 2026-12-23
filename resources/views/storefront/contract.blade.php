<x-layouts::storefront title="Mesafeli satış sözleşmesi">
    <article class="max-w-3xl space-y-4 leading-relaxed text-zinc-700">
        <h1 class="text-2xl font-semibold text-zinc-900">Mesafeli satış sözleşmesi</h1>
        <flux:callout icon="information-circle" heading="Bu metin eğitim projesi için hazırlanmış bir örnektir, hukuki geçerliliği yoktur." />
        <h2 class="text-lg font-semibold text-zinc-900">Taraflar ve konu</h2>
        <p>Bu sözleşme, {{ config('app.name') }} üzerinden alışveriş yapan alıcı ile ürünü satan mağaza arasında, ürünün satışı ve teslimiyle ilgilidir. {{ config('app.name') }} alıcı ile satıcıyı buluşturan aracıdır.</p>
        <h2 class="text-lg font-semibold text-zinc-900">Sipariş ve ödeme</h2>
        <p>Ürünün adı, fiyatı, kargo ücreti ve toplam tutar ödeme sayfasında gösterilir. Sipariş, ödeme onaylandığında oluşur. Ürün ödeme sırasında tükenirse tutarın tamamı iade edilir.</p>
        <h2 class="text-lg font-semibold text-zinc-900">Teslimat</h2>
        <p>Ürünler, alıcının seçtiği adrese satıcı tarafından kargolanır. Farklı satıcılardan alınan ürünler ayrı kargolarla gelir.</p>
        <h2 class="text-lg font-semibold text-zinc-900">Cayma hakkı</h2>
        <p>Alıcı, ürünü teslim aldıktan sonra 14 gün içinde iade talebi oluşturabilir.</p>
    </article>
</x-layouts::storefront>
