<?php
// Sahte örnek dosyalar (eski adı "klasör"). Her dosya kendi bölümlerine ve son seçilen görünümüne sahiptir.
// Not mutlaka bir dosyadadır; dosyaya konmamış notlar sabit 'notlar' dosyasındadır (arayüzde "Notlar").
// Alanlar: id, ad (en çok 24, benzersiz), renk, ikon, bolumler [id, ad], gorunum (liste|kanban|zaman), sabit.
// Bölüm id'leri yalnızca dosya içinde benzersizdir; notlar `dosya` + `bolum` alanlarıyla buraya bağlanır.
// 'spor' bilerek boş: boş dosyanın görünümünü denemek için.

return [
    'dosyalar' => [
        ['id' => 'notlar', 'ad' => 'Notlar',    'renk' => 'kraft',  'ikon' => 'notlar', 'sabit' => true,
         'gorunum' => 'liste',
         'bolumler' => [['id' => 'genel', 'ad' => 'Genel']]],

        ['id' => 'okul',   'ad' => 'Okul',      'renk' => 'mavi',   'ikon' => 'kitap',  'sabit' => false,
         'gorunum' => 'kanban',
         'bolumler' => [['id' => 'yapilacak', 'ad' => 'Yapılacak'], ['id' => 'suruyor', 'ad' => 'Sürüyor']]],

        ['id' => 'sosyal', 'ad' => 'Sosyal',    'renk' => 'gul',    'ikon' => 'kalp',   'sabit' => false,
         'gorunum' => 'zaman',
         'bolumler' => [['id' => 'genel', 'ad' => 'Genel']]],

        ['id' => 'ev',     'ad' => 'Ev & Para', 'renk' => 'hardal', 'ikon' => 'ev',     'sabit' => false,
         'gorunum' => 'liste',
         'bolumler' => [['id' => 'yapilacak', 'ad' => 'Yapılacak'], ['id' => 'odendi', 'ad' => 'Ödendi']]],

        ['id' => 'spor',   'ad' => 'Spor',      'renk' => 'zeytin', 'ikon' => 'halter', 'sabit' => false,
         'gorunum' => 'liste',
         'bolumler' => [['id' => 'genel', 'ad' => 'Genel']]],
    ],

    // Dosya oluştururken seçilebilen renkler (anahtar = tokens.css'teki --klasor-<anahtar>)
    'renkler' => [
        'adacayi' => 'Adaçayı', 'kraft' => 'Kraft', 'hardal' => 'Hardal',
        'zeytin'  => 'Zeytin',  'mavi'  => 'Mavi',  'gul'    => 'Gül',
    ],

    // Seçilebilen ikonlar (anahtar = includes/ikonlar.php'deki ad)
    'ikonlar' => [
        'klasor' => 'Dosya', 'kitap' => 'Kitap', 'ev' => 'Ev', 'kalp' => 'Kalp',
        'cuzdan' => 'Cüzdan', 'yildiz' => 'Yıldız', 'halter' => 'Halter', 'kalem' => 'Kalem',
    ],

    // Görünüm adları (dosya sayfasındaki seçici için)
    'gorunumler' => ['liste' => 'Liste', 'kanban' => 'Kanban', 'zaman' => 'Zaman çizelgesi'],
];
