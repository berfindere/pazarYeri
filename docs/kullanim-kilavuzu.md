# AlGötür kullanım kılavuzu

Demo hesaplar: admin `admin@example.com`, satıcı `satici1@example.com` … `satici5@example.com`, müşteri `musteri1@example.com` … `musteri20@example.com`. Kendi bilgisayarınızda şifre `password`, canlı sitede kurulumda belirlenen demo şifresidir.

## Müşteri

**Üye olmak.** Hesabım → Üye ol. Ad, e-posta ve şifre yeterlidir.

**Adres eklemek.** Hesabım → Adreslerim → Yeni adres. Adres olmadan ödeme yapılamaz.

**Alışveriş**

1. Ürünü arayın veya kategoriden seçin. Yazım hataları düzeltilir.
2. Renk ve beden seçip **Sepete ekle**'ye basın. Farklı satıcıların ürünleri aynı sepette durur.
3. Sepette varsa kupon kodunu girin (`HOSGELDIN10` ile %10 indirim), **Ödemeye geç**'e basın.
4. Adresi seçin, sözleşmeyi onaylayın ve **Öde**'ye basın. Kart bilgisi iyzico'nun sayfasında girilir.

Deneme kartı: `5528 7900 0000 0008`, son kullanma `12/30`, CVC `123`. Gerçek para çekilmez.

**Siparişi izlemek.** Hesabım → Siparişlerim. Her satıcının gönderisi ayrı ilerler, takip numarası burada görünür.

**İade ve yorum.** Ürün teslim edildikten sonra sipariş ayrıntısında **İade et** (14 gün içinde) ve **Değerlendir** düğmeleri çıkar.

## Satıcı

**Mağaza açmak.** Müşteri hesabıyla girip sayfanın altındaki **Satıcı ol**'a basın. Başvuruyu admin onaylar.

**Ürün eklemek.** Satıcı paneli → Yeni ürün. Ad, kategori, görsel (en fazla 2 MB) ve en az bir varyant girin.

**Sipariş göndermek**

1. Satıcı paneli → Siparişler → **Aç**.
2. **Onayla ve hazırla**'ya basın.
3. Kargo firmasını ve takip numarasını yazıp **Kargoya verdim**'e basın.
4. Ürün ulaşınca **Teslim edildi**'ye basın.

Kargoya vermeden önce sipariş iptal edilebilir; müşterinin parası iade edilir.

**İadeler ve kazanç.** İade talepleri menüsünden talebi onaylayın veya reddedin. Kazanç özeti panelin ilk sayfasındadır.

## Admin

Yönetim paneli `/admin` adresindedir.

| Yapılacak iş | Yer |
| --- | --- |
| Günlük ciro, satış grafiği, en çok satanlar | Panel |
| Siparişleri görmek, Excel veya CSV indirmek | Siparişler |
| Satıcı başvurusunu onaylamak | Satıcılar |
| Yorum yayınlamak | Yorumlar |
| Kategori, marka, kupon ve banner düzenlemek | Kendi menüleri |
| Satıcı ödemelerini görmek | Hakedişler |
