# Bildirim cron'u

`cron/bildirimler.php` şu işleri yapar:

1. **Hatırlatıcılar:** zamanı gelmiş (`tetik_utc <= şimdi`) ve gönderilmemiş hatırlatıcıları site içi bildirime (zil) çevirir.
   Tamamlanmış ya da çöpteki notun hatırlatıcısı tetiklenmez. Notun ana tarih anı (saatsizde yerel günün sonu) 15 dakikadan fazla
   geçmişse hatırlatıcı bildirim üretilmeden kapatılır; 1 gün ve daha uzun "önce" seçeneklerinde ayrıca 24 saatten eski tetikler kapatılır.
2. **E-posta özeti:** e-postası doğrulanmış ve özeti açık kullanıcılara, kendi saat dilimlerinde gönderim saati geçince günde bir
   (haftalıkta yalnızca pazartesi) özet gönderir. Boş özet gönderilmez.
3. **Periyodik asistan soruları:** zamanı gelmiş (`sonraki_calisma <= şimdi`) etkin takip şablonları için bir bekleyen soru kaydı
   (`asistan_bekleyenler`) ve "periyodik_soru" bildirimi ekler; `sonraki_calisma` şimdiden sonraki ilk zamana ilerler. Kaçırılan periyotlar
   birikmez: cevaplanmamış eski kayıt "kaçırıldı" olur, şablon başına en çok bir bekleyen soru vardır.
4. **Temizlik:** okunmuş ve 90 günden eski bildirimler silinir.
5. **Eski kayıt temizliği:** kullanılmış ya da süresi dolmuş ve 7 günden eski e-posta jetonları; 30 günden eski başarısız giriş denemeleri
   ve hız sınırı kayıtları; 24 saatten eski, hiçbir eklentiye bağlanmamış yüklemeler (veritabanı satırı ve dosya); 90 günden eski biten
   periyodik soru kayıtları; `depo/oturumlar/` içinde 2 saatten eski `sess_*` oturum dosyaları. Silinen sayılar `--ayrinti` çıktısındadır.

Zaman bütçesi: `config.php` içinde `'cron' => ['butce_sn' => 240]` (varsayılan 240 sn). Aşılırsa e-posta özetinde kalan kullanıcılar
bir sonraki çalıştırmaya kalır (günlüğe yazılır). Adım sırası: hatırlatıcılar, periyodik sorular, temizlikler, **en son e-posta özeti**.
Özette her kullanıcıdan önce kullanılan bellek `memory_limit`'in %70'ini aşmışsa kalanlar sonraki çalıştırmaya bırakılır (`-1` ise kontrol yok).
Ölümcül hatada (ör. bellek dolması) kapanış işlevi günlüğe yazar ve gönderilmemiş özetin sahiplenmesini geri alır. Kilit dosyası açılamazsa betik günlüğe hata yazıp 1 koduyla çıkar.

Betik yalnızca komut satırından çalışır (web'den çağrılırsa 404 verir), `flock` ile tek örnek çalışır ve her çalıştırma
tekrar çalıştırılabilir: aynı hatırlatıcı ya da aynı günün özeti ikinci kez gönderilmez.
Hatalar ve çalıştırma özeti `depo/gunluk/cron.log` dosyasına yazılır.

## Hosting kurulumu

Hosting panelinde (cPanel "Cron Jobs" ya da benzeri) 15 dakikada bir çalışacak bir görev ekleyin:

```
*/15 * * * * php /home/KULLANICI/PROJE_YOLU/cron/bildirimler.php
```

- `php` yolu hostingte farklı olabilir (örn. `/usr/local/bin/php` ya da `/opt/cpanel/ea-php82/root/usr/bin/php`); sürüm 8.1 ya da üstü olmalı.
- Betik varsayılan olarak sessizdir (cron her çıktıyı e-posta ile bildirir). Sonuç satırını görmek için `--ayrinti` ekleyin.
- Sıklık 15 dakikadan seyrek olursa hatırlatıcılar ve özetler o kadar gecikir; saatlik çalıştırma da kabul edilebilir.
- `config/config.php` içindeki `posta.surucu` hostingte `smtp` olmalı; `gunluk` sürücüsü e-postayı göndermez, yalnızca `depo/gunluk/eposta.log`'a yazar.
- `depo/gunluk/` dizini web sunucusunun ve cron kullanıcısının yazabileceği bir yerde olmalıdır.
- İsteğe bağlı: `config.php` içine `'bildirim' => ['saatsiz_saat' => '09:00']` eklenerek saatsiz (tüm gün) notlarda "tam zamanında"
  hatırlatıcının yerel saati değiştirilebilir (varsayılan 09:00).

## Geliştirmede deneme

```
php cron/bildirimler.php --ayrinti
php cron/bildirimler.php --ayrinti --simdi="2026-12-10 06:00"   # şimdiki anı UTC olarak verir; yalnızca uygulama.ortam = 'gelistirme'
```

Yerelde `posta.surucu = 'gunluk'` iken özet e-postaları `depo/gunluk/eposta.log` dosyasına düşer.
