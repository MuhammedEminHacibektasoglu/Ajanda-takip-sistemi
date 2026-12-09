<?php
// Seçili günün paneli (Ay, Hafta, Yıl görünümlerinde): üstte hızlı ekleme kutusu, altında o günün notları.
// Gün seçilince başlık ve liste güncellenir; içeriği takvim.js doldurur.
//
// Beklenen değişken: $dosyalar
/** @var array $dosyalar */
?>
<aside class="kart gun-paneli" id="gun-paneli" aria-labelledby="gun-paneli-baslik">
    <h2 class="gun-paneli__baslik" id="gun-paneli-baslik"></h2>
    <?php require __DIR__ . '/takvim-ekle.php'; ?>
    <ul class="gun-paneli__liste" id="gun-paneli-liste" aria-live="polite"></ul>
    <a class="baglanti" id="gun-paneli-gun" href="/takvim.php?gorunum=gun">Gün görünümünde aç</a>
</aside>
