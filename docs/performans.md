# Performans raporu

Ölçüm: MySQL 8, 1.000 ürün, 3.500 varyant, 80 sipariş, geliştirme ortamı. Süreler 20 isteğin ortancasıdır; bilgisayara göre değişir, sorgu sayıları değişmez.

## Sonuç

Ana sayfa 1.000 üründe **7 sorguyla** açılıyor (hedef: 15'ten az).

![Debugbar: ana sayfa 7 sorgu](ana-sayfa-debugbar.png)

| Ana sayfa | Sorgu |
| --- | --- |
| Ziyaretçi | 7 |
| Giriş yapmış müşteri | 12 |
| Önbellek boşken ilk açılış | 14 |

## Önce ve sonra

| Sayfa | Sorgu | SQL süresi | Toplam süre |
| --- | --- | --- | --- |
| Ana sayfa | 14 → 7 | 11,9 → 4,7 ms | 47 → 35 ms |
| Kategori | 15 → 14 | 10,3 → 11,1 ms | 56 → 51 ms |
| Ürün | 17 → 16 | 7,1 → 4,5 ms | 22 → 23 ms |
| Arama | 13 → 13 | 25,7 → 20,9 ms | 54 → 49 ms |
| Mağaza | 14 → 13 | 12,1 → 10,7 ms | 57 → 54 ms |

Belirgin kazanç ana sayfadadır. Diğer sayfalardaki birkaç milisaniyelik farklar ölçüm oynaması olabilir.

## Yapılanlar

**Önbellek** (`app/Services/StorefrontCache.php`)

| Ne | Süre | Ne zaman temizlenir |
| --- | --- | --- |
| Ana sayfa: bannerlar, çok satanlar, yeni gelenler | 10 dakika | Ürün, satıcı veya banner değişince |
| Kategori ağacı | Süresiz | Kategori değişince |
| Arama sözlüğü | 1 gün | Ürün, marka veya satıcı değişince |

Fiyat ve stok önbelleğe alınmaz, her zaman veritabanından okunur.

**İndeksler.** `slug`, `seller_id`, `category_id` ve `status` ilk haftadan beri indekslidir. Birlikte sorgulanan sütunlar için dört bileşik indeks eklendi; `EXPLAIN` çıktısında MySQL'in dördünü de seçtiği görüldü.

| Tablo | Sütunlar | Kullanan ekran |
| --- | --- | --- |
| `products` | `category_id, status, created_at` | Kategori sayfası |
| `orders` | `payment_status, created_at` | Satış raporları |
| `sub_orders` | `seller_id, status, delivered_at` | Satıcı siparişleri ve kazancı |
| `reviews` | `product_id, is_approved, rating` | Ürün puanı |

**Kuyruk.** E-postalar, ürün görsellerinin küçültülmesi ve aylık hakediş raporu kuyrukta çalışır. Küçük görsel hazır olana kadar özgün görsel gösterilir.

**N+1 koruması.** Geliştirme ortamında N+1 sorgu hata verir. Testler, ürün sayısı artınca sorgu sayısının artmadığını kontrol eder.

## Ölçümü tekrarlamak

```bash
php artisan migrate:fresh --seed
php artisan db:seed --class=PerformanceSeeder   # ürün sayısını 1.000'e tamamlar
php artisan serve
```

Ana sayfayı açıp Debugbar'ın **Queries** sekmesine bakın. Örnek veriye dönmek için ilk komutu yeniden çalıştırın.
