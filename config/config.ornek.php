<?php
// Örnek yapılandırma. Bu dosyayı config/config.php olarak kopyalayıp doldurun.
// config.php git'e girmez (sırlar içerir).

return [
    'uygulama' => [
        'ad'      => 'Günlük Ajanda',
        'url'     => 'http://localhost:8000',
        'ortam'   => 'gelistirme',   // 'gelistirme' | 'uretim' (üretimde hata ayrıntısı gösterilmez)
        'anahtar' => 'BURAYA-UZUN-RASTGELE-BIR-DIZE-YAZIN',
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
    // Yasal sayfalarda (/kullanim-sartlari, /kvkk) görünen veri sorumlusu bilgileri
    'yasal' => [
        'sorumlu_ad'       => 'Ad Soyad',
        'iletisim_eposta'  => 'iletisim@ornek.com',
        'guncelleme'       => '9 Aralık 2026',
    ],
];
