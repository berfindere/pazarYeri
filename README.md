# AlGötür

Laravel 13 ile geliştirilen çok satıcılı e-ticaret pazaryeri. Satıcılar mağaza açıp ürün listeler, müşteriler satın alır, platform her satıştan komisyon alır.

**Teknolojiler:** Laravel 13, Livewire 4, Flux, Filament 5, Tailwind CSS, MySQL 8, Pest, spatie/laravel-permission, spatie/laravel-medialibrary

**Canlı site:** https://pazaryeri-production-132254eb.up.railway.app

## Gereksinimler

- PHP 8.4.1 veya üzeri (`composer.lock` içindeki paketler 8.3 ile kurulmaz)
- Composer 2
- Node.js 22
- MySQL 8

Windows ve macOS'ta PHP ile Composer için en kolay yol [Laravel Herd](https://herd.laravel.com).

## Kurulum

1. Projeyi indirin:

   ```bash
   git clone https://github.com/berfindere/pazarYeri.git
   cd pazarYeri
   git switch develop
   ```

2. MySQL'de boş bir veritabanı oluşturun:

   ```sql
   CREATE DATABASE pazaryeri CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. Paketleri kurun ve ayar dosyasını oluşturun:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   php artisan storage:link
   ```

4. `.env` dosyasındaki `DB_USERNAME` ve `DB_PASSWORD` alanlarına kendi MySQL bilgilerinizi yazın.

5. Tabloları ve örnek verileri oluşturun:

   ```bash
   php artisan migrate:fresh --seed
   ```

   Bu komut veritabanındaki her şeyi silip baştan kurar. Örnek ürün görselleri de işlendiği için yarım dakika kadar sürer.

6. Arayüzü derleyip siteyi açın:

   ```bash
   npm install
   npm run build
   php artisan serve
   ```

   Site <http://localhost:8000> adresinde açılır. Arayüz üzerinde çalışırken `npm run build` yerine ayrı bir terminalde `npm run dev` kullanın.

### E-postalar

Doğrulama ve şifre sıfırlama e-postalarını görmek için [Mailpit](https://mailpit.axllent.org) çalıştırın; gelen kutusu <http://localhost:8025> adresindedir. Mailpit çalışmıyorsa e-postalar `storage/logs/laravel.log` dosyasına yazılır.

## Örnek hesaplar

Hepsinin şifresi `password`.

| Rol | E-posta |
| --- | --- |
| Admin | `admin@example.com` |
| Satıcı | `satici1@example.com` … `satici5@example.com` |
| Müşteri | `musteri1@example.com` … `musteri20@example.com` |

Örnek veride ayrıca 15 kategori, 10 marka, 100 ürün, 80 sipariş, ürün yorumları, 3 kupon ve 3 banner bulunur. Ürün görselleri kategoriye göre hazırlanmış çizimlerdir.

## Roller ve paneller

| Rol | Panel | Koşul |
| --- | --- | --- |
| Müşteri | `/hesabim` | Her yeni üye müşteri olur |
| Satıcı | `/satici` | Mağaza başvurusu onaylanmış olmalı |
| Admin | `/admin` | Yetkisi olmayan 403 alır |

## Sepet kuralları

- Kargo her satıcı için ayrı hesaplanır: 49,90 TL, 300 TL ve üzeri ücretsiz (`config/shop.php`).
- Misafir sepeti, giriş yapınca üyenin sepetine eklenir.
- Kupon yalnızca ürün tutarını düşürür. Örnek kuponlar: `HOSGELDIN10` (%10), `INDIRIM50` (500 TL üzeri 50 TL), `ESKIKUPON` (süresi dolmuş).

## Ödeme

`.env` dosyasındaki `PAYMENT_DRIVER` ödeme yöntemini belirler:

- `simulator`: para çekmeyen deneme ekranı. Ödemeyi onaylayıp reddederek akış denenir. Canlı ortamda çalışmaz.
- `iyzico`: iyzico'nun ödeme sayfası. [Sandbox panelindeki](https://sandbox-merchant.iyzipay.com) **Ayarlar → Firma Ayarları** sayfasından alınan anahtarlar `IYZICO_API_KEY` ve `IYZICO_SECRET_KEY` alanlarına yazılır.

Nasıl çalışır:

1. "Öde" düğmesi sepetin kopyasını `checkout_attempts` tablosuna yazar ve ödeme sayfasını açar. Sipariş henüz yoktur.
2. Ödeme bitince iyzico müşteriyi `/odeme/donus` adresine gönderir. Sonuç iyzico'dan ayrıca sorulur.
3. `CreateOrder` tek transaction içinde stoğu kilitleyip düşer, 1 sipariş ve satıcı başına 1 alt sipariş oluşturur, sepeti boşaltır.
4. Ürün bu sırada tükendiyse sipariş oluşmaz ve ödeme iade edilir.

E-postalar, görsel küçültme ve hakediş raporu kuyrukta çalışır; işlenmeleri için ayrı bir terminalde `php artisan queue:work` çalıştırın. Yarım kalan ödemeleri kontrol eden zamanlanmış görev `php artisan schedule:work` ile çalışır.

## Sipariş yaşam döngüsü

Onay bekliyor → Hazırlanıyor → Kargoya verildi → Teslim edildi. Satıcı, kargoya vermeden önce siparişi iptal edebilir. Geçerli geçişler `app/Enums/SubOrderStatus.php` içindedir, diğerleri reddedilir.

- **İptal:** ürünler stoğa döner, satıcının ürün ve kargo tutarı iade edilir.
- **İade:** müşteri teslimden sonraki 14 gün içinde talep açar, satıcı sonuçlandırır. Kargo ücreti iade edilmez, kupon indirimi ürünün payı kadar düşülür.
- **Yorum:** yalnızca ürünü teslim alan müşteri yazabilir, admin `/admin/yorumlar` ekranından yayınlar.
- **Bildirim:** her durum değişikliği müşteriye e-posta ve site içi bildirim olarak gider.

## Admin paneli ve raporlar

`/admin` paneli Filament ile hazırlandı (`app/Filament`). Kullanıcı, satıcı, kategori, marka, ürün, sipariş, hakediş, kupon, banner ve yorumlar buradan yönetilir; siparişler Excel veya CSV olarak indirilir.

- **Ciro:** ödenmiş siparişlerin toplamıdır (`app/Services/Reports/SalesReport.php`).
- **Komisyon:** satıcıya özel oran varsa o, yoksa kategorinin oranı uygulanır ve sipariş anında kaydedilir.
- **Satıcı kazancı:** teslim edilen ürünlerden hesaplanır, iade edilenler düşülür.
- **Hakediş:** her ayın 15'inde geçen ay için kendiliğinden oluşur. Elle oluşturmak için `php artisan payouts:generate 2026-11`.

## Vitrin adresleri

| Sayfa | Adres |
| --- | --- |
| Ana sayfa | `/` |
| Kategori | `/kategori/{slug}?sirala=fiyat-artan` |
| Ürün | `/urun/{slug}` |
| Arama ve filtre | `/arama?q=ayakkabı&marka=zirve&min=100&max=2500&beden=42&puan=4` |
| Mağaza | `/magaza/{slug}` |

Satıcı olmak isteyen üye `/hesabim/satici-basvurusu` adresinden başvurur, admin `/admin/saticilar` ekranından onaylar ve satıcıya e-posta gider.

Sayfa altındaki Debugbar (`APP_DEBUG=true` iken) sorgu sayısını gösterir. Geliştirme ortamında N+1 sorgu hata verir.

## Arama

Yazım hataları düzeltilir: "ayakabı" yazan ayakkabıları görür (`app/Services/ProductSearch.php`). Arama Laravel Scout üzerinden Meilisearch'e de taşınabilir: `composer require meilisearch/meilisearch-php`, `.env` içinde `SCOUT_DRIVER=meilisearch`, `MEILISEARCH_HOST` ve `MEILISEARCH_KEY`, ardından `php artisan scout:import "App\Models\Product"`. Meilisearch ile henüz denenmedi.

## Belgeler

- [Proje raporu (PDF)](docs/proje-raporu.pdf)
- [Kullanım kılavuzu](docs/kullanim-kilavuzu.md)
- [ER diyagramı](docs/er-diyagrami.md)
- REST API: [docs/api.md](docs/api.md), Postman koleksiyonu: [docs/algotur.postman_collection.json](docs/algotur.postman_collection.json)
- Performans raporu: [docs/performans.md](docs/performans.md)
- [Test çıktısı](docs/test-ciktisi.png)

## Canlı yayın (Railway)

Site, kuyruk işçisi ve zamanlanmış görevler `Dockerfile` ile tek kapta çalışır. İlk açılışta tablolar kurulur ve örnek veri yüklenir.

1. Railway'de bir **MySQL** ve bu depodan (`main` dalı) bir servis oluşturun.
2. Servise `/app/storage/app` adresine bağlı bir **Volume** ekleyin. Görseller ve uygulama anahtarı burada durur.
3. Servise bir alan adı üretin (port `8080`).
4. Değişkenleri girin:

| Değişken | Değer |
| --- | --- |
| `DB_URL` | `${{MySQL.MYSQL_URL}}` |
| `DEMO_PASSWORD` | Demo hesapların şifresi |
| `IYZICO_API_KEY`, `IYZICO_SECRET_KEY` | iyzico sandbox anahtarları |

Kalan ayarlar (`APP_ENV=production`, `APP_DEBUG=false` vb.) `Dockerfile` içindedir. Railway'in deneme planı SMTP ile e-posta göndermediği için canlıda e-posta doğrulaması kapalıdır (`EMAIL_VERIFICATION=false`) ve e-postalar günlüğe yazılır.

## Testler ve kod kontrolü

```bash
php artisan test           # Testler (bellekte SQLite kullanır, MySQL'e dokunmaz)
./vendor/bin/pint          # Kod biçimini düzeltir
composer types:check       # Larastan
```

## Veritabanı

ER diyagramı: [docs/er-diyagrami.md](docs/er-diyagrami.md). dbdiagram.io'da açmak için [docs/er-diyagrami.dbml](docs/er-diyagrami.dbml) dosyasının içeriğini oraya yapıştırın.

- Fiyatlar `decimal(10,2)` olarak saklanır.
- Ürün adı, fiyat ve adres sipariş anında sipariş tablolarına kopyalanır.
- Stok `product_variants` tablosundadır.
- Durum alanları veritabanında İngilizce saklanır; Türkçe karşılıkları `app/Enums` içindeki `label()` metotlarındadır.

## Çalışma düzeni

- `main` dalına doğrudan push yapılmaz. Her görev `develop`'tan açılan kendi dalında yapılır: `feature/sepet`, `fix/stok-hatasi`.
- Dal, Pull Request ile `develop`'a birleşir. Birleştirmeden önce testlerin geçtiği kontrol edilir.
- Push öncesi `./vendor/bin/pint` çalıştırılır.
- `.env` dosyası ve API anahtarları GitHub'a yüklenmez.
