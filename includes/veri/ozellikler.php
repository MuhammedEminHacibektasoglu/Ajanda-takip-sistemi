<?php
// Özellik türleri ve kullanıcının tanımladığı özellikler (sahte veri).

return [
    // Sistemin sunduğu temel türler. Anahtar = tür kimliği = ikon adı.
    'tipler' => [
        'sure'  => ['ad' => 'Süre',  'aciklama' => 'Dakika ya da saat. Yolculuk, işin süresi gibi.', 'ornek' => '1 sa 30 dk'],
        'para'  => ['ad' => 'Para',  'aciklama' => 'Gelir ya da harcama. İleride istatistiğe dönüşür.', 'ornek' => '₺250'],
        'metin' => ['ad' => 'Metin', 'aciklama' => 'Uzun açıklama gerekiyorsa nota buradan eklenir.', 'ornek' => 'Sunum hazır olsun'],
        'sayi'  => ['ad' => 'Sayı',  'aciklama' => 'Kişi sayısı, sayfa sayısı gibi tam sayılar.', 'ornek' => '4'],
    ],

    // Kullanıcının adlandırdığı özellikler (sahte veri).
    //   ust_uste : aynı anda başka zamanlarla çakışabilir mi? (yalnızca süre türünde anlamlı, diğerlerinde null)
    //   kullanim : kaç notta kullanıldığı (sahte sayı)
    //   eklenme  : kaç gün önce eklendi; sayfa bunu tarihe çevirir
    'tanimli' => array_map(
        fn(array $o) => [
            'ad' => $o[0], 'tip' => $o[1], 'ust_uste' => $o[2], 'kullanim' => $o[3],
            'eklenme' => date('Y-m-d', strtotime("-{$o[4]} day")),
        ],
        [
            ['İşin süresi',      'sure',  false, 24, 60],
            ['Yolculuk süresi',  'sure',  true,   9, 45],
            ['Ders süresi',      'sure',  false, 15, 12],
            ['Mola süresi',      'sure',  true,   5,  5],
            ['Harcama',          'para',  null,  17, 38],
            ['Bütçe',            'para',  null,   3,  3],
            ['Açıklama',         'metin', null,  12, 52],
            ['Adres',            'metin', null,   2,  1],
            ['Kişi sayısı',      'sayi',  null,   6, 20],
            ['Sayfa sayısı',     'sayi',  null,   4,  7],
        ]
    ),
];
