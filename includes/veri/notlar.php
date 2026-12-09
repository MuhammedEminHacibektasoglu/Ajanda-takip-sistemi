<?php
// Sahte örnek notlar. Veritabanı gelene kadar tüm sayfalar buradan okur.
// Tarihler bugüne göre hesaplanır; takvim ve ajanda her gün dolu görünür.
//
// Alanlar:
//   dosya       : includes/veri/dosyalar.php'deki dosya id'si ('notlar' = dosyasız not)
//   bolum       : o dosyanın bölüm id'si
//   tamamlandi  : bool; tamamlama bölümden bağımsızdır (bölüm değişmez)
//   tarih/saat  : zaman (başlangıç). tarih boşsa not "zamansız"dır (zaman çizelgesi ve takvimde görünmez)
//   bitis_tarih / bitis_saat : isteğe bağlı bitiş; bitiş varsa not o güne kadar uzar
//   etiketler   : includes/veri/etiketler.php id dizisi
//   silindi     : bool; true ise çöp kutusundadır
//   hatirlatici, ozellikler : eskisi gibi

$gun = fn(int $fark): string => date('Y-m-d', strtotime("$fark day"));

return [
    [
        'id' => 1, 'baslik' => 'Mat101 dersi', 'dosya' => 'okul', 'bolum' => 'yapilacak', 'tamamlandi' => false,
        'tarih' => $gun(0), 'saat' => '10:00', 'bitis_tarih' => $gun(0), 'bitis_saat' => '12:00',
        'etiketler' => ['ders'], 'silindi' => false, 'hatirlatici' => '15 dk önce',
        'ozellikler' => [
            ['ad' => 'İşin süresi', 'tip' => 'sure', 'deger' => '2 sa'],
        ],
    ],
    [
        'id' => 2, 'baslik' => 'Kütüphaneye kitap iadesi', 'dosya' => 'okul', 'bolum' => 'yapilacak', 'tamamlandi' => false,
        'tarih' => $gun(0), 'saat' => '12:30', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => [], 'silindi' => false, 'hatirlatici' => '',
        'ozellikler' => [],
    ],
    [
        'id' => 3, 'baslik' => 'Kulüp toplantısı', 'dosya' => 'sosyal', 'bolum' => 'genel', 'tamamlandi' => false,
        'tarih' => $gun(0), 'saat' => '16:30', 'bitis_tarih' => $gun(0), 'bitis_saat' => '18:00',
        'etiketler' => ['toplanti'], 'silindi' => false, 'hatirlatici' => '1 sa önce',
        'ozellikler' => [
            ['ad' => 'İşin süresi', 'tip' => 'sure', 'deger' => '1 sa'],
            ['ad' => 'Açıklama', 'tip' => 'metin', 'deger' => 'Bütçe konuşulacak, sunum hazır olsun.'],
        ],
    ],
    [
        'id' => 4, 'baslik' => 'Mantar yemeği', 'dosya' => 'sosyal', 'bolum' => 'genel', 'tamamlandi' => true,
        'tarih' => $gun(-1), 'saat' => '19:30', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => ['yemek'], 'silindi' => false, 'hatirlatici' => '',
        'ozellikler' => [
            ['ad' => 'Harcama', 'tip' => 'para', 'deger' => '₺180'],
            ['ad' => 'Açıklama', 'tip' => 'metin', 'deger' => 'Kestane mantarı, krema, sarımsak.'],
        ],
    ],
    [
        'id' => 5, 'baslik' => 'DnD için buluşma', 'dosya' => 'sosyal', 'bolum' => 'genel', 'tamamlandi' => false,
        'tarih' => $gun(1), 'saat' => '19:00', 'bitis_tarih' => $gun(1), 'bitis_saat' => '23:00',
        'etiketler' => ['oyun'], 'silindi' => false, 'hatirlatici' => '1 sa önce',
        'ozellikler' => [
            ['ad' => 'Yolculuk süresi', 'tip' => 'sure', 'deger' => '40 dk'],
            ['ad' => 'Kişi sayısı', 'tip' => 'sayi', 'deger' => '5'],
        ],
    ],
    [
        'id' => 6, 'baslik' => 'Spor salonu', 'dosya' => 'notlar', 'bolum' => 'genel', 'tamamlandi' => false,
        'tarih' => $gun(2), 'saat' => '07:30', 'bitis_tarih' => $gun(2), 'bitis_saat' => '08:30',
        'etiketler' => ['saglik'], 'silindi' => false, 'hatirlatici' => 'Tam zamanında',
        'ozellikler' => [
            ['ad' => 'İşin süresi', 'tip' => 'sure', 'deger' => '1 sa'],
        ],
    ],
    [
        'id' => 7, 'baslik' => 'Arkadaş toplantısı', 'dosya' => 'sosyal', 'bolum' => 'genel', 'tamamlandi' => false,
        'tarih' => $gun(3), 'saat' => '20:00', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => ['toplanti', 'yemek'], 'silindi' => false, 'hatirlatici' => '',
        'ozellikler' => [
            ['ad' => 'Harcama', 'tip' => 'para', 'deger' => '₺300'],
            ['ad' => 'Kişi sayısı', 'tip' => 'sayi', 'deger' => '4'],
        ],
    ],
    [
        'id' => 8, 'baslik' => 'Fizik ödevi teslimi', 'dosya' => 'okul', 'bolum' => 'suruyor', 'tamamlandi' => false,
        'tarih' => $gun(5), 'saat' => '23:59', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => ['ders'], 'silindi' => false, 'hatirlatici' => '1 gün önce',
        'ozellikler' => [
            ['ad' => 'Açıklama', 'tip' => 'metin', 'deger' => '3. ve 5. sorular kaldı.'],
        ],
    ],
    [
        'id' => 9, 'baslik' => 'Fatura öde', 'dosya' => 'ev', 'bolum' => 'odendi', 'tamamlandi' => true,
        'tarih' => $gun(-2), 'saat' => '', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => [], 'silindi' => false, 'hatirlatici' => '',
        'ozellikler' => [
            ['ad' => 'Harcama', 'tip' => 'para', 'deger' => '₺640'],
        ],
    ],
    [
        'id' => 10, 'baslik' => 'Diş randevusu', 'dosya' => 'notlar', 'bolum' => 'genel', 'tamamlandi' => false,
        'tarih' => $gun(8), 'saat' => '14:00', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => ['saglik'], 'silindi' => false, 'hatirlatici' => '1 gün önce',
        'ozellikler' => [
            ['ad' => 'Yolculuk süresi', 'tip' => 'sure', 'deger' => '25 dk'],
        ],
    ],
    [
        'id' => 11, 'baslik' => 'Haftalık market alışverişi için liste hazırla ve bütçeyi kontrol et', 'dosya' => 'ev', 'bolum' => 'yapilacak', 'tamamlandi' => false,
        'tarih' => $gun(1), 'saat' => '18:00', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => ['yemek'], 'silindi' => false, 'hatirlatici' => '',
        'ozellikler' => [
            ['ad' => 'Harcama', 'tip' => 'para', 'deger' => '₺420'],
        ],
    ],
    [
        'id' => 12, 'baslik' => 'Kira ödemesi', 'dosya' => 'ev', 'bolum' => 'yapilacak', 'tamamlandi' => false,
        'tarih' => $gun(6), 'saat' => '', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => [], 'silindi' => false, 'hatirlatici' => '1 gün önce',
        'ozellikler' => [
            ['ad' => 'Harcama', 'tip' => 'para', 'deger' => '₺7500'],
        ],
    ],
    [
        'id' => 13, 'baslik' => 'Mat101 vize çalışması', 'dosya' => 'okul', 'bolum' => 'yapilacak', 'tamamlandi' => false,
        'tarih' => $gun(4), 'saat' => '14:00', 'bitis_tarih' => $gun(4), 'bitis_saat' => '17:00',
        'etiketler' => ['ders'], 'silindi' => false, 'hatirlatici' => '1 sa önce',
        'ozellikler' => [
            ['ad' => 'İşin süresi', 'tip' => 'sure', 'deger' => '3 sa'],
            ['ad' => 'Açıklama', 'tip' => 'metin', 'deger' => 'Türev ve integral tekrarı, çıkmış sorular.'],
            ['ad' => 'Kişi sayısı', 'tip' => 'sayi', 'deger' => '3'],
        ],
    ],
    [
        // Zamansız not: tarih boş, takvim ve zaman çizelgesinde görünmez
        'id' => 14, 'baslik' => 'Çamaşırları ütüle', 'dosya' => 'notlar', 'bolum' => 'genel', 'tamamlandi' => false,
        'tarih' => '', 'saat' => '', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => [], 'silindi' => false, 'hatirlatici' => '',
        'ozellikler' => [],
    ],
    [
        'id' => 15, 'baslik' => 'Konser bileti al', 'dosya' => 'notlar', 'bolum' => 'genel', 'tamamlandi' => true,
        'tarih' => $gun(-3), 'saat' => '21:00', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => [], 'silindi' => false, 'hatirlatici' => '',
        'ozellikler' => [
            ['ad' => 'Harcama', 'tip' => 'para', 'deger' => '₺350'],
        ],
    ],
    [
        // Çok günlük not: bitiş tarihi var, üç güne yayılır
        'id' => 16, 'baslik' => 'Kamp hafta sonu', 'dosya' => 'sosyal', 'bolum' => 'genel', 'tamamlandi' => false,
        'tarih' => $gun(9), 'saat' => '', 'bitis_tarih' => $gun(11), 'bitis_saat' => '',
        'etiketler' => ['seyahat', 'oyun'], 'silindi' => false, 'hatirlatici' => '1 gün önce',
        'ozellikler' => [
            ['ad' => 'Kişi sayısı', 'tip' => 'sayi', 'deger' => '6'],
        ],
    ],
    [
        'id' => 17, 'baslik' => 'Sunum hazırla', 'dosya' => 'okul', 'bolum' => 'suruyor', 'tamamlandi' => false,
        'tarih' => '', 'saat' => '', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => ['ders'], 'silindi' => false, 'hatirlatici' => '',
        'ozellikler' => [
            ['ad' => 'Ders süresi', 'tip' => 'sure', 'deger' => '2 sa'],
        ],
    ],
    [
        'id' => 18, 'baslik' => 'Yaz tatili için yer bak', 'dosya' => 'notlar', 'bolum' => 'genel', 'tamamlandi' => false,
        'tarih' => '', 'saat' => '', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => ['seyahat'], 'silindi' => false, 'hatirlatici' => '',
        'ozellikler' => [],
    ],
    [
        // Silinmiş not: yalnızca çöp kutusunda görünür
        'id' => 19, 'baslik' => 'Eski alışveriş listesi', 'dosya' => 'notlar', 'bolum' => 'genel', 'tamamlandi' => false,
        'tarih' => $gun(-10), 'saat' => '', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => ['yemek'], 'silindi' => true, 'hatirlatici' => '',
        'ozellikler' => [],
    ],
    [
        // İkinci çok günlük not: Kamp ile iki gün çakışır (takvimde bantların farklı satırlara yerleşmesini gösterir)
        'id' => 20, 'baslik' => 'Fizik proje haftası', 'dosya' => 'okul', 'bolum' => 'yapilacak', 'tamamlandi' => false,
        'tarih' => $gun(8), 'saat' => '09:00', 'bitis_tarih' => $gun(10), 'bitis_saat' => '17:00',
        'etiketler' => ['ders'], 'silindi' => false, 'hatirlatici' => '1 gün önce',
        'ozellikler' => [
            ['ad' => 'Açıklama', 'tip' => 'metin', 'deger' => 'Üç gün boyunca laboratuvar çalışması.'],
        ],
    ],
    [
        'id' => 21, 'baslik' => 'Eski ders programı', 'dosya' => 'okul', 'bolum' => 'yapilacak', 'tamamlandi' => false,
        'tarih' => '', 'saat' => '', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => ['ders'], 'silindi' => true, 'hatirlatici' => '',
        'ozellikler' => [],
    ],
    [
        'id' => 22, 'baslik' => 'Doğum günü hediye fikirleri', 'dosya' => 'sosyal', 'bolum' => 'genel', 'tamamlandi' => true,
        'tarih' => $gun(-6), 'saat' => '', 'bitis_tarih' => '', 'bitis_saat' => '',
        'etiketler' => [], 'silindi' => true, 'hatirlatici' => '',
        'ozellikler' => [
            ['ad' => 'Harcama', 'tip' => 'para', 'deger' => '₺400'],
        ],
    ],
];
