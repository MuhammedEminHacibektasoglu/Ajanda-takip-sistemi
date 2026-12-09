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
    ],
];
