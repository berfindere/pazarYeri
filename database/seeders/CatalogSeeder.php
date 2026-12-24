<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * 15 kategori (5 ana, 10 alt), 10 marka ve 100 ürün.
 */
class CatalogSeeder extends Seeder
{
    /**
     * Ana kategori => komisyon oranı, satan mağaza, alt kategoriler.
     * Alt kategori => bedenler ve ürünler (ürün adı => TL fiyatı).
     */
    private const CATALOG = [
        'Elektronik' => ['commission' => 8, 'seller' => 'teknoloji-duragi', 'children' => [
            'Telefon ve Aksesuar' => ['sizes' => [null], 'products' => [
                'Akıllı Telefon 128 GB' => 14999, 'Akıllı Telefon 256 GB' => 19999, 'Silikon Telefon Kılıfı' => 249, 'Hızlı Şarj Adaptörü' => 399, 'Manyetik Powerbank' => 899,
                'Cam Ekran Koruyucu' => 149, 'Araç İçi Telefon Tutucu' => 299, 'Örgülü USB-C Kablo' => 129, 'Kablosuz Şarj Standı' => 599, 'Akıllı Saat' => 3499,
            ]],
            'Bilgisayar' => ['sizes' => [null], 'products' => [
                'Dizüstü Bilgisayar 14"' => 27999, 'Oyuncu Bilgisayarı 16"' => 45999, 'Kablosuz Mouse' => 449, 'Mekanik Klavye' => 1299, '27" Monitör' => 6499,
                'Harici SSD 1 TB' => 2799, 'USB-C Çoklayıcı' => 799, 'Web Kamerası' => 999, 'Bluetooth Kulaklık' => 1499, 'Laptop Standı' => 549,
            ]],
        ]],
        'Giyim' => ['commission' => 15, 'seller' => 'moda-sokagi', 'children' => [
            'Kadın Giyim' => ['sizes' => ['S', 'M', 'L'], 'products' => [
                'Çiçekli Midi Elbise' => 899, 'Yüksek Bel Kot Pantolon' => 749, 'Oversize Gömlek' => 599, 'Triko Hırka' => 699, 'Pileli Etek' => 549,
                'Basic Tişört' => 249, 'Kaşe Kaban' => 2499, 'Keten Pantolon' => 799, 'Saten Bluz' => 649, 'Trençkot' => 1999,
            ]],
            'Erkek Giyim' => ['sizes' => ['M', 'L', 'XL'], 'products' => [
                'Slim Fit Gömlek' => 599, 'Kapüşonlu Sweatshirt' => 749, 'Chino Pantolon' => 699, 'Polo Yaka Tişört' => 449, 'Deri Görünümlü Ceket' => 1599,
                'Yün Kazak' => 899, 'Regular Kot Pantolon' => 799, 'Şişme Mont' => 2299, 'Eşofman Altı' => 499, 'Blazer Ceket' => 1799,
            ]],
        ]],
        'Ev ve Yaşam' => ['commission' => 12, 'seller' => 'evim-guzel', 'children' => [
            'Mutfak' => ['sizes' => [null], 'products' => [
                'Granit Tencere Seti' => 2499, 'Çelik Çaydanlık' => 899, 'Filtre Kahve Makinesi' => 2999, 'Seramik Kupa Seti' => 449, 'Bambu Kesme Tahtası' => 249,
                'Şef Bıçağı' => 399, 'Cam Saklama Kabı Seti' => 599, 'El Blenderi' => 1199, 'Döküm Tava' => 799, '24 Parça Yemek Takımı' => 3499,
            ]],
            'Ev Tekstili' => ['sizes' => ['Tek Kişilik', 'Çift Kişilik'], 'products' => [
                'Pamuklu Nevresim Takımı' => 999, 'Yün Yorgan' => 1499, 'Pike Takımı' => 699, 'Lastikli Çarşaf' => 299, 'Polar Battaniye' => 449,
                'Yatak Örtüsü' => 1199, 'Alez' => 249, 'Uyku Seti' => 1799, 'Saten Nevresim Takımı' => 1599, 'Kapitone Yatak Örtüsü' => 1399,
            ]],
        ]],
        'Kitap ve Hobi' => ['commission' => 10, 'seller' => 'kitap-limani', 'children' => [
            'Kitap' => ['sizes' => [null], 'products' => [
                'Yeni Başlayanlar İçin PHP' => 320, 'Veritabanı Tasarımı' => 380, 'Anadolu Mutfağı' => 290, 'Resimli Dünya Atlası' => 450, 'Çocuklar İçin Bilim Deneyleri' => 180,
                'İngilizce Dil Bilgisi' => 240, 'Bahçe Bakım Rehberi' => 210, 'Fotoğrafçılığa Giriş' => 275, 'Satranç Açılışları' => 195, 'Kısa Öyküler Seçkisi' => 160,
            ]],
            'Hobi ve Oyun' => ['sizes' => [null], 'products' => [
                '1000 Parça Puzzle' => 349, 'Ahşap Satranç Takımı' => 799, 'Akrilik Boya Seti' => 299, 'Strateji Kutu Oyunu' => 699, 'Eskiz Defteri' => 149,
                'Maket Uçak Seti' => 899, 'Örgü Başlangıç Seti' => 399, 'Suluboya Kalem Seti' => 449, 'Kelime Oyunu' => 379, 'Ahşap Boyama Seti' => 249,
            ]],
        ]],
        'Spor ve Outdoor' => ['commission' => 12, 'seller' => 'spor-dunyasi', 'children' => [
            'Spor Ayakkabı' => ['sizes' => ['38', '40', '42', '44'], 'products' => [
                'Koşu Ayakkabısı' => 2499, 'Yürüyüş Ayakkabısı' => 1999, 'Basketbol Ayakkabısı' => 2999, 'Halı Saha Ayakkabısı' => 1699, 'Tenis Ayakkabısı' => 2299,
                'Trekking Botu' => 3299, 'Günlük Sneaker' => 1899, 'Antrenman Ayakkabısı' => 1799, 'Su Geçirmez Outdoor Ayakkabı' => 2799, 'Patika Koşu Ayakkabısı' => 3499,
            ]],
            'Fitness ve Kamp' => ['sizes' => [null], 'products' => [
                'Yoga Matı' => 399, 'Ayarlanabilir Dambıl Seti' => 4999, 'Direnç Bandı Seti' => 299, 'Atlama İpi' => 149, '4 Kişilik Kamp Çadırı' => 3999,
                'Uyku Tulumu' => 1499, 'Katlanır Kamp Sandalyesi' => 699, 'Çelik Termos 1 L' => 799, 'Kafa Lambası' => 349, 'Sırt Çantası 40 L' => 1999,
            ]],
        ]],
    ];

    private const BRANDS = ['Novatek', 'Lumira', 'Karaçam', 'Mavera', 'Pelikan Ev', 'Defne', 'Atlasya', 'Zirve', 'Punto', 'Yalın'];

    private const COLORS = ['Siyah', 'Beyaz', 'Lacivert', 'Gri', 'Kırmızı', 'Yeşil'];

    public function run(): void
    {
        $brands = collect(self::BRANDS)->map(fn (string $name): Brand => Brand::factory()->create([
            'name' => $name,
            'slug' => Str::slug($name),
        ]));

        // Örnek görseller kuyruk beklemeden işlensin.
        config(['media-library.queue_connection_name' => 'sync']);

        $sort = 0;

        foreach (self::CATALOG as $parentName => $group) {
            $seller = Seller::query()->where('slug', $group['seller'])->firstOrFail();
            $parent = $this->createCategory($parentName, $group['commission'], ++$sort);

            $childSort = 0;

            foreach ($group['children'] as $childName => $child) {
                $category = $this->createCategory($childName, $group['commission'], ++$childSort, $parent);

                foreach ($child['products'] as $productName => $price) {
                    $product = Product::factory()->create([
                        'seller_id' => $seller->id,
                        'category_id' => $category->id,
                        'brand_id' => $brands->random()->id,
                        'name' => $productName,
                        'slug' => Str::slug($productName),
                        'created_at' => now()->subDays(fake()->numberBetween(1, 120)),
                        'description' => "{$productName}, {$childName} kategorisinde {$seller->store_name} güvencesiyle satışta.",
                    ]);

                    // Kitapların rengi olmaz.
                    $colors = $childName === 'Kitap' ? [null] : fake()->randomElements(self::COLORS, 2);

                    $this->createVariants($product, $colors, $child['sizes'], $price);
                    $this->addImages($product, $category);
                }
            }
        }
    }

    private function createCategory(string $name, int $commission, int $sort, ?Category $parent = null): Category
    {
        return Category::factory()->create([
            'parent_id' => $parent?->id,
            'name' => $name,
            'slug' => Str::slug($name),
            'commission_rate' => $commission,
            'sort' => $sort,
        ]);
    }

    /**
     * Her ürüne kategorisinin örnek çizimlerinden ikisi eklenir.
     */
    private function addImages(Product $product, Category $category): void
    {
        // Görsel işleme yavaş olduğu için testlerde atlanır.
        if (app()->runningUnitTests()) {
            return;
        }

        foreach (fake()->randomElements([1, 2, 3], 2) as $number) {
            $product->addMedia(database_path("seeders/images/products/{$category->slug}-{$number}.webp"))
                ->preservingOriginal()
                ->toMediaCollection('images');
        }
    }

    /**
     * @param  array<int, string|null>  $colors
     * @param  array<int, string|null>  $sizes
     */
    private function createVariants(Product $product, array $colors, array $sizes, int $price): void
    {
        // Ürünlerin yaklaşık üçte biri indirimlidir.
        $isDiscounted = fake()->boolean(33);

        $number = 0;

        foreach ($colors as $index => $color) {
            // İkinci renk %10 daha pahalıdır; varyant seçilince fiyatın değiştiği görülür.
            $colorPrice = $index === 0 ? $price : round($price * 1.1);

            foreach ($sizes as $size) {
                ProductVariant::factory()->for($product)->create([
                    'sku' => sprintf('PY-%04d-%02d', $product->id, ++$number),
                    'color' => $color,
                    'size' => $size,
                    'price' => $colorPrice,
                    'discount_price' => $isDiscounted ? round($colorPrice * 0.8, 2) : null,
                    'stock' => fake()->numberBetween(0, 50),
                ]);
            }
        }
    }
}
