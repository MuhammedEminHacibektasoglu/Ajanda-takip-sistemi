<?php
// Örnek yapılandırma. Bu dosyayı config/config.php olarak kopyalayıp doldurun.
// config.php git'e girmez (sırlar içerir).

return [
    'uygulama' => [
        'ad'      => 'Günlük Ajanda',   // tanıtım sayfasında marka adı (boşsa "Ajanda")
        'url'     => 'http://localhost:8000',
        'ortam'   => 'uretim',   // 'uretim' (varsayılan; hata ayrıntısı gösterilmez, e-posta günlüğe yazılmaz) | 'gelistirme'. Yerelde gelistirme yap: config.php'de 'gelistirme' yaz.
        // true: çerez her zaman Secure olur ve HTTP istekleri HTTPS'e 301 ile yönlendirilir. HTTPS'li hostingte true yapın.
        // Site TLS'i bir ters vekilde (yük dengeleyici, CDN) sonlandırıyorsa önce aşağıdaki 'guvenilir_vekiller'i doldurun; yoksa yönlendirme döngüsü olur.
        'zorla_https' => false,
        'anahtar' => 'BURAYA-UZUN-RASTGELE-BIR-DIZE-YAZIN',
        // Herkese açık GitHub deposu, ör. 'https://github.com/sahip/depo'. Boşsa tanıtım sayfasında GitHub kartı ve bağlantıları görünmez.
        // Yıldız sayısı sunucuda API'den çekilir, depo/onbellek/github.json'da 1 saat tutulur.
        'github'  => '',
        // 'github_api' => 'https://api.github.com',  // yalnızca sınama için taban adres (varsayılan bu)
    ],
    // Depo: yüklenen dosyalar, oturumlar, günlükler, önbellek, cron kilidi (alt klasörleri yuklemeler/, gunluk/, oturumlar/, onbellek/ ilk kullanımda 0750 ile açılır).
    // Varsayılan (satır yoksa): uygulama kökündeki depo/. Git ile dağıtımda (KURULUM.md) depoyu ve bu dosyayı web kökünün DIŞINA koyun:
    // bu dosya domains/<alan>/ajanda-ozel/config.php ise aşağıdaki satır depoyu onun yanına (ajanda-ozel/depo) kurar; böylece yeniden dağıtım hiçbirini silmez.
    // Mutlak yol olmalıdır. config/config.php yerelde kalıyorsa (geliştirme) bu satırı açmayın ya da dirname(__DIR__) . '/depo' yazın.
    // 'depo_yolu' => __DIR__ . '/depo',
    'veritabani' => [
        // Hostinger: 'localhost' (çoğu planda; hPanel'de veritabanı sayfasından doğrulayın). Ad ve kullanıcı hesap önekiyle başlar: 'u123456789_ajanda'.
        'sunucu'  => '127.0.0.1',
        'port'    => 3306,
        'ad'      => 'ajanda',
        'kullanici' => 'ajanda',
        'sifre'   => '',
    ],
    'posta' => [
        'surucu'  => 'smtp',         // 'smtp' (varsayılan) | 'gunluk' (yalnızca geliştirme: depo/gunluk/eposta.log'a yazar; üretimde gönderim reddedilir)
        'gonderen_eposta' => 'ajanda@ornek.com',
        'gonderen_ad'     => 'Günlük Ajanda',
        // Hostinger e-posta: smtp_sunucu 'smtp.hostinger.com'; port 465 + 'ssl' (ya da 587 + 'tls'); kullanıcı = e-posta hesabının tam adresi.
        'smtp_sunucu' => '',
        'smtp_port'   => 587,
        'smtp_kullanici' => '',
        'smtp_sifre'  => '',
        // Bağlantı güvenliği. 'tls' (varsayılan): STARTTLS, 587 · 'ssl': örtük TLS, 465 · '': şifresiz, YALNIZCA yerel sınama için
        // (şifre ve e-posta içeriği düz metin gider). Anahtar hiç yazılmazsa kapı numarasından seçilir: 465 → ssl, diğerleri → tls.
        'smtp_guvenlik' => 'tls',
        // Siteden bir UTC gününde gönderilebilecek en çok e-posta (doğrulama, sıfırlama, özet… hepsi sayılır). Dolunca e-posta gönderilmez, günlüğe yazılır. 0 = sınırsız.
        'gunluk_sinir' => 300,
    ],
    // Bot koruması (kayıt ve şifremi unuttum formları).
    'bot' => [
        // Bütün site için saatte en çok başarılı kayıt (IP'den bağımsız). Aşılırsa kayıt formu 429 ile "daha sonra tekrar deneyin" der. 0 = sınırsız.
        'kayit_saatlik' => 30,
    ],
    // Google reCAPTCHA v2 ("Ben robot değilim" kutusu) yalnızca kayıt ve şifremi unuttum formlarında.
    // İki anahtardan biri boşsa reCAPTCHA tamamen KAPALIDIR (betik, kutu, denetim ve CSP değişikliği yok).
    // Anahtar almak: https://www.google.com/recaptcha/admin → "+" → tür: "Challenge (v2)" → "I'm not a robot" onay kutusu →
    // alan adını (ör. alanadiniz.com) ekleyin → "site anahtarı" ve "gizli anahtar" burada. Gizli anahtar sırdır; yalnızca sunucudaki config'e yazın.
    // Yerelde denemek için Google'ın herkese açık sınama anahtarları (her doğrulama geçer, kutuda uyarı yazısı çıkar):
    //   site_anahtari: 6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI   gizli_anahtar: 6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe
    'recaptcha' => [
        'site_anahtari' => '',
        'gizli_anahtar' => '',
    ],
    // IP başına hız sınırı: eylem => [en çok deneme, pencere (saniye)]. Bu anahtar hiç yazılmazsa aşağıdaki varsayılanlar geçerlidir.
    'hiz_siniri' => [
        'kayit'           => [10, 900],    // 15 dakikada 10 kayıt denemesi
        'sifirlama'       => [5, 3600],    // saatte 5 şifre sıfırlama isteği
        'dogrulama'       => [5, 3600],    // saatte 5 doğrulama e-postası isteği
        'eposta_degistir' => [5, 3600],    // saatte 5 e-posta değiştirme isteği
    ],
    // Site bir ters vekilin (yük dengeleyici, CDN) arkasındaysa vekilin adresi (ya da CIDR: '10.0.0.0/8'). Bu adresten gelen isteklerde
    // istemci IP'si X-Forwarded-For'un en sağdaki güvenilmeyen adresidir. Boş bırakılırsa yalnızca bağlantının IP'si kullanılır (güvenli varsayılan).
    'guvenilir_vekiller' => [],
    // Kullanıcı başına veri kotaları. Bu anahtar hiç yazılmazsa aşağıdaki varsayılanlar geçerlidir. Aşılınca işlem 422 ile reddedilir.
    'kota' => [
        'not'         => 20000,   // hesaptaki toplam not (çöp dahil)
        'liste'       => 50,
        'bolum'       => 30,      // liste başına
        'tur'         => 50,      // kullanıcının kendi eklenti türleri
        'not_eklenti' => 30,      // not başına eklenti
        'metin_mb'    => 5,       // tüm eklenti metinlerinin toplamı (MB)
    ],
    // Cron (cron/bildirimler.php) zaman bütçesi, saniye: bu süre dolunca kalan işler sonraki çalıştırmaya bırakılır
    'cron' => [
        'butce_sn' => 240,
    ],
    // Dosya yükleme sınırları (kullanıcı başına). Tek dosya sınırı 5 MB'dır (Yukleme::EN_COK_BAYT).
    'yukleme' => [
        'bagsiz_en_cok_dosya' => 20,    // henüz bir nota bağlanmamış (kaydedilmemiş not / vazgeçilmiş) en çok dosya sayısı
        'bagsiz_en_cok_mb'    => 50,    // …ya da toplam MB; hangisi önce dolarsa
        'kota_mb'             => 200,   // kullanıcının tüm dosyalarının toplamı
    ],
    // Yasal sayfalarda (/kullanim-sartlari, /kvkk) görünen veri sorumlusu bilgileri
    'yasal' => [
        'sorumlu_ad'       => 'Ad Soyad (öğrenci)',
        'iletisim_eposta'  => 'iletisim@alanadi.com',
        'guncelleme'       => '12 Aralık 2026',
    ],
];
