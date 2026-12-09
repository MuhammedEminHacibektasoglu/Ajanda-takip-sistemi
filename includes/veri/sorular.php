<?php
// Rehberli sorular. Projenin ayırt edici fikri burada.
// Not hızlı eklemeyle KAYDEDİLDİKTEN SONRA, başlıkta anahtar kelimelerden biri geçerse küçük ve atlanabilir bir
// öneri olarak soru çıkar (assets/js/rehber.js); cevap, ilgili özellik olarak nota eklenir. Bir not için en çok
// 2 soru sorulur; not zaten o özelliğe sahipse sorulmaz. Anahtarı boş olan soru ("genel") şimdilik önerilmez.
// Anahtarlar küçük harfle ve kök hâlinde yazılır: "yemek" değil "yeme", çünkü
// ek alınca "yemeği" olur (k→ğ). Karşılaştırma Türkçe küçük harfle yapılır.

return [
    [
        'id' => 'sure-bulusma',
        'anahtarlar' => ['buluşma', 'toplantı', 'randevu', 'görüşme'],
        'soru' => 'Ne kadar sürecek?',
        'ozellik' => 'İşin süresi', 'tip' => 'sure',
        'secenekler' => ['30 dk', '1 sa', '2 sa'],
    ],
    [
        'id' => 'yolculuk',
        'anahtarlar' => ['buluşma', 'randevu', 'gidiş', 'yolculuk', 'ziyaret'],
        'soru' => 'Oraya varman ne kadar sürer?',
        'ozellik' => 'Yolculuk süresi', 'tip' => 'sure',
        'secenekler' => ['15 dk', '30 dk', '1 sa'],
    ],
    [
        'id' => 'kisi',
        'anahtarlar' => ['dnd', 'oyun', 'kulüp', 'kulüb', 'kulup', 'arkadaş', 'parti', 'toplantı'],
        'soru' => 'Kaç kişi olacak?',
        'ozellik' => 'Kişi sayısı', 'tip' => 'sayi',
        'secenekler' => ['2', '4', '6'],
    ],
    [
        'id' => 'harcama',
        'anahtarlar' => ['yeme', 'market', 'alışveriş', 'fatura', 'kira', 'sinema', 'kahve'],
        'soru' => 'Ne kadar harcamayı düşünüyorsun?',
        'ozellik' => 'Harcama', 'tip' => 'para',
        'secenekler' => ['₺100', '₺250', '₺500'],
    ],
    [
        'id' => 'ders',
        'anahtarlar' => ['ders', 'sınav', 'ödev', 'mat', 'fizik', 'çalış'],
        'soru' => 'Kaç saat ayıracaksın?',
        'ozellik' => 'İşin süresi', 'tip' => 'sure',
        'secenekler' => ['1 sa', '2 sa', '3 sa'],
    ],
    [
        'id' => 'genel',
        'anahtarlar' => [],
        'soru' => 'Kısa bir açıklama eklemek ister misin?',
        'ozellik' => 'Açıklama', 'tip' => 'metin',
        'secenekler' => [],
    ],
];
