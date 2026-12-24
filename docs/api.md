# AlGötür API

Adres: `/api/v1` (yerelde `http://127.0.0.1:8000/api/v1`). Yanıtlar JSON'dur, fiyatlar TL cinsinden metindir: `"209.90"`.

## Postman ile denemek

1. Postman'de **Import** düğmesine basıp [algotur.postman_collection.json](algotur.postman_collection.json) dosyasını seçin.
2. **Giriş yap** isteğini gönderin. Jeton sonraki isteklere kendiliğinden eklenir.
3. İstekleri yukarıdan aşağıya gönderin. Ürün, varyant ve sipariş numarası önceki yanıttan alınır.

Canlı siteyi denemek için koleksiyonun `base_url` değişkenini değiştirin.

## Uç noktalar

| İstek | Açıklama | Giriş |
| --- | --- | --- |
| `POST /auth/login` | `email`, `password`, `device_name` alır; `token` ve `user` döner | |
| `GET /auth/me` | Giriş yapan üye | ✓ |
| `POST /auth/logout` | Kullanılan jetonu siler (204) | ✓ |
| `GET /categories` | Kategori ağacı | |
| `GET /products` | Ürün listesi, arama ve filtre | |
| `GET /products/{slug}` | Ürün, görselleri ve varyantları | |
| `GET /cart` | Sepet ve toplamlar | ✓ |
| `POST /cart/items` | `variant_id` ve `quantity` (boşsa 1) ile sepete ekler (201) | ✓ |
| `PATCH /cart/items/{id}` | `quantity` ile adedi değiştirir | ✓ |
| `DELETE /cart/items/{id}` | Ürünü sepetten çıkarır | ✓ |
| `GET /orders` | Üyenin siparişleri, yeniden eskiye | ✓ |
| `GET /orders/{order_number}` | Sipariş ayrıntısı | ✓ |

Giriş isteyenlere `Authorization: Bearer <token>` başlığı eklenir. Jeton 30 gün geçerlidir. Sepet ve sipariş için e-posta adresi doğrulanmış olmalıdır. Sepet web sitesindekiyle aynıdır.

### Ürün filtreleri

| Parametre | Örnek |
| --- | --- |
| `q` | `ayakkabı` (yazım hatası düzeltilir) |
| `category`, `brand` | adres adı: `ayakkabi`, `zirve` |
| `min_price`, `max_price` | `100`, `2500` |
| `color`, `size` | `Siyah`, `42` |
| `rating` | en az puan, `1`–`5` |
| `sort` | `en-yeni`, `fiyat-artan`, `fiyat-azalan`, `cok-degerlendirilen` |
| `page`, `per_page` | sayfa başına en çok 50, varsayılan 24 |

Liste yanıtlarında `data`, `links` ve `meta` (`current_page`, `last_page`, `total`) bulunur. Siparişler sayfa başına 15'tir.

## Hatalar

Bütün hatalar aynı biçimdedir. `errors` yalnızca alan hatalarında bulunur.

```json
{
    "message": "Gönderilen bilgiler geçersiz.",
    "code": "validation_failed",
    "errors": { "cart": ["Stokta yalnızca 3 adet var."] }
}
```

| Durum | `code` |
| --- | --- |
| 401 | `unauthenticated` |
| 403 | `forbidden`, `email_not_verified` |
| 404 | `not_found` |
| 405 | `method_not_allowed` |
| 422 | `validation_failed` |
| 429 | `too_many_requests` (`Retry-After` başlığı kaç saniye bekleneceğini söyler) |
| 500 | `server_error` |

İstek sınırı üye veya IP başına dakikada 60, girişte e-posta başına dakikada 5'tir.
