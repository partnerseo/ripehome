# Instagram DM Botu ve Yorum Otomasyonu — Kurulum

Bu kurulumdan sonra:
- Instagram'dan gelen **DM'lere yapay zeka botu** yanıt verir (web sitesindeki botla aynı bilgi ve kurallarla).
- Bir gönderiye **anahtar kelimeli yorum** gelince (ör. "fiyat") herkese açık yanıt + **özel DM** gider.
- Tüm konuşmalar admin panelde görünür: **Mesajlar → Sohbetler (Bot)**. Oradan temsilci olarak yanıt verebilirsiniz.
- Instagram uygulamasından elle yanıt verirseniz, bot o sohbette **otomatik susar**.

> Meta arayüzündeki menü adları zaman zaman değişir. Aşağıdaki adlar Aralık 2026 itibarıyla Meta belgelerindeki adlardır.

---

## 1. Instagram hesabı

1. Instagram hesabı **Profesyonel (İşletme)** hesap olmalı.
   Instagram → Ayarlar → Hesap türü ve araçlar → Profesyonel hesaba geç.
2. Mesajlara erişim izni: Instagram → Ayarlar → **Mesajlar ve hikaye yanıtları** → **Mesaj kontrolleri** →
   **Bağlı araçlar** → **Mesajlara erişime izin ver** seçeneğini açın.

## 2. Meta geliştirici uygulaması

1. https://developers.facebook.com → **My Apps** → **Create App**.
2. Kullanım senaryosu olarak **"Manage messaging & content on Instagram"** (Instagram'da mesajlaşma ve içerik yönetimi) seçin.
3. Uygulama panelinde **Instagram → API setup with Instagram login** sayfasına gidin.
4. **Permissions** bölümünde şu izinlerin ekli olduğundan emin olun:
   - `instagram_business_basic`
   - `instagram_business_manage_messages`
   - `instagram_business_manage_comments`
5. **Generate access tokens** bölümünde **Add account** ile RipeHome Instagram hesabına giriş yapın,
   ardından **Generate token** deyin.
   - Çıkan token → `INSTAGRAM_ACCESS_TOKEN`
   - Hesabın yanında görünen Instagram ID → `INSTAGRAM_ACCOUNT_ID`
6. Aynı sayfadaki **Instagram app secret** → `INSTAGRAM_APP_SECRET`

> Kendi işletme hesabınız için kullanılan uygulamalar **Standard Access** ile çalışır ve **App Review gerekmez**.
> Uygulama geliştirme (Development) modundayken yalnızca uygulamada rolü olan hesaplar test edebilir.
> Gerçek müşterilerin mesajları için uygulamayı **Live (Yayında)** moda alın; bunun için gizlilik politikası
> adresi istenir: `https://ripehome.com.tr/tr/gizlilik-politikasi`

## 3. Sunucu ayarları (`backend/.env`)

```env
INSTAGRAM_ENABLED=true
INSTAGRAM_ACCOUNT_ID=17841400000000000
INSTAGRAM_ACCESS_TOKEN=IGAA...
INSTAGRAM_APP_SECRET=abc123...
INSTAGRAM_VERIFY_TOKEN=kendiniz-uydurun-uzun-rastgele-bir-metin
SITE_URL=https://ripehome.com.tr

# Bot yanıtları için (web sitesi botuyla aynı anahtar)
ANTHROPIC_API_KEY=sk-ant-...
```

Ardından sunucuda:

```bash
cd backend
composer install
php artisan migrate
php artisan config:cache
php artisan instagram:check     # ayarları ve bağlantıyı kontrol eder
```

**Cron (token yenileme için zorunlu):** Instagram token'ı 60 günde bir sona erer. Sistem haftada bir otomatik
yeniler; bunun için cPanel → Cron Jobs'a şunu ekleyin (her dakika):

```
* * * * * cd /home/KULLANICI/backend && php artisan schedule:run >> /dev/null 2>&1
```

Yenileme başarısız olursa Telegram'a uyarı gelir. Elle yenilemek için: `php artisan instagram:refresh-token`

## 4. Webhook (Meta'nın mesajları sunucuya iletmesi)

Uygulama panelinde **Instagram → API setup with Instagram login → Configure webhooks**:

| Alan | Değer |
|---|---|
| Callback URL | `https://ripehome.com.tr/api/instagram/webhook` (`php artisan instagram:check` çıktısındaki adres) |
| Verify token | `.env`'deki `INSTAGRAM_VERIFY_TOKEN` ile aynı |

**Verify and save** deyin, ardından şu alanlara abone olun (Subscribe):
- `messages`
- `comments`

> Sunucu logunda (`storage/logs/laravel.log`) **"Instagram webhook: geçersiz imza"** görürseniz `INSTAGRAM_APP_SECRET`
> yanlıştır. Instagram app secret yerine **App settings → Basic → App secret** değerini deneyin.

## 5. Otomasyonları tanımlayın (admin panel)

**Instagram → Instagram Otomasyonları → Yeni otomasyon**

| Alan | Örnek |
|---|---|
| Anahtar kelimeler | `fiyat, price, bilgi, dm` |
| Herkese açık yanıt | `{kullanici} DM'den detayları gönderdik 📩` (her satır bir varyant) |
| Özel mesaj (DM) | Boş bırakın → yapay zeka yoruma göre kişisel DM yazar ve ürün linkleri ekler |

- Anahtar kelime boş bırakılırsa **tüm yorumlarda** çalışır.
- "Sadece bu gönderi" ile kuralı tek gönderiye sınırlayabilirsiniz (Medya ID, **Instagram Yorumları** listesinde görünür).
- Gelen tüm yorumlar ve otomasyon sonuçları **Instagram → Instagram Yorumları** listesindedir.

## Instagram kuralları (bilmekte fayda var)

- **Yorum → DM:** Yorum başına yalnızca **1 özel mesaj** gönderilebilir, yorumdan sonraki **7 gün** içinde.
  Kişi DM'den yanıt verirse sohbet bot ile normal devam eder.
- **24 saat kuralı:** Müşterinin son mesajından sonra 24 saat içinde serbestçe yanıt verilir.
  Admin panelden temsilci yanıtları 24 saatten sonra **7 güne kadar** "insan temsilci" etiketiyle gönderilir.
- Mesaj metni en fazla 1000 bayt; uzun yanıtlar otomatik bölünür.
- Bot yalnızca RipeHome, ürünler ve siparişler hakkında konuşur; fiyatları Instagram'da söylemez,
  siteye üye girişi yapmaya yönlendirir (sitedeki fiyat kuralıyla aynı).
