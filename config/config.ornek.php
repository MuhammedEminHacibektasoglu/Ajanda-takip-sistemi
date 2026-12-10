<?php
// Örnek yapılandırma. Bu dosyayı config/config.php olarak kopyalayıp doldurun.
// config.php git'e girmez (sırlar içerir).

return [
    'uygulama' => [
        'ad'      => 'Günlük Ajanda',   // tanıtım sayfasında marka adı (boşsa "Ajanda")
        'url'     => 'http://localhost:8000',
        'ortam'   => 'gelistirme',   // 'gelistirme' | 'uretim' (üretimde hata ayrıntısı gösterilmez)
        'anahtar' => 'BURAYA-UZUN-RASTGELE-BIR-DIZE-YAZIN',
        // Herkese açık GitHub deposu, ör. 'https://github.com/sahip/depo'. Boşsa tanıtım sayfasında GitHub kartı ve bağlantıları görünmez.
        // Yıldız sayısı sunucuda API'den çekilir, depo/onbellek/github.json'da 1 saat tutulur.
        'github'  => '',
        // 'github_api' => 'https://api.github.com',  // yalnızca sınama için taban adres (varsayılan bu)
    ],
    'veritabani' => [
        'sunucu'  => '127.0.0.1',
        'port'    => 3306,
        'ad'      => 'ajanda',
        'kullanici' => 'ajanda',
        'sifre'   => '',
    ],
    'posta' => [
        'surucu'  => 'gunluk',       // 'gunluk' (depo/gunluk/eposta.log'a yazar) | 'smtp'
        'gonderen_eposta' => 'ajanda@ornek.com',
        'gonderen_ad'     => 'Günlük Ajanda',
        'smtp_sunucu' => '',
        'smtp_port'   => 587,
        'smtp_kullanici' => '',
        'smtp_sifre'  => '',
        'smtp_guvenlik' => 'tls',    // 'tls' (STARTTLS, 587) | 'ssl' (465) | '' (şifresiz, yalnızca yerel sınama). Boş bırakılırsa kapı numarasından seçilir.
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
        'sorumlu_ad'       => 'Ad Soyad',
        'iletisim_eposta'  => 'iletisim@ornek.com',
        'guncelleme'       => '9 Aralık 2026',
    ],
];
