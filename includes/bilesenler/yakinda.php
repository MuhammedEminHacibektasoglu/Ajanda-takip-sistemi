<?php
// GEÇİCİ yer tutucu sayfa gövdesi: menüdeki yeni sayfalar kendi Geçiş Planı adımına gelene kadar
// boş durum gösterir. Sayfa gerçek içeriğe kavuşunca kendi dosyasına geçer, bu bileşen kullanılmaz.
//
// Beklenen değişkenler: $baslik, $altBaslik (kısa açıklama), $mesaj (boş durum metni)
/** @var string $baslik */
/** @var string $altBaslik */
/** @var string $mesaj */
?>
<main class="icerik" id="icerik">
    <header class="sayfa-basligi">
        <div>
            <h1><?= e($baslik) ?> <span class="rozet">Yakında</span></h1>
            <p class="sayfa-basligi__alt"><?= e($altBaslik) ?></p>
        </div>
    </header>
    <p class="bos-durum"><?= e($mesaj) ?></p>
</main>
