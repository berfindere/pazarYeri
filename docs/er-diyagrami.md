# ER diyagramı

![PazarYeri ER diyagramı](er-diyagrami.svg)

- Çatallı uç 1–N, düz uç 1–1 ilişkiyi gösterir. `?` işaretli alanlar boş olabilir.
- Kesikli çizgi: `media` tablosu ürüne yabancı anahtarla değil, `model_type` + `model_id` ile bağlanır.
- `created_at` ve `updated_at` alanları diyagramda gösterilmez.
- Roller `spatie/laravel-permission` paketinin `roles` ve `model_has_roles` tablolarındadır.

Düzenlenebilir sürüm: [er-diyagrami.dbml](er-diyagrami.dbml)
