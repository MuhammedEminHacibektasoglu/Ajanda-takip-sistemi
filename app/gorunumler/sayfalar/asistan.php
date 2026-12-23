<?php
// Şablonlar sayfası (kod adı asistan). Beklenen: $sablonlar (AsistanSablonu::hepsi), $tz. Etkileşim public/assets/js/asistan.js'tedir.
$bolumler = [
    'not' => ['Görev şablonları', 'Soruları cevaplayarak görev oluşturursun. Hazır şablonları kullanabilir ya da kendi şablonunu yapabilirsin.'],
    'periyodik' => ['Takip soruları (periyodik)', 'Belirlediğin saatte Gelen Kutusu’na bir soru düşer; cevabın tamamlanmış bir kayıt olarak saklanır. Uyku, harcama gibi şeyleri düzenli takip etmek için.'],
];
?>
<div class="as">
    <header class="as__ust">
        <h1 class="sayfa-baslik">Şablonlar</h1>
        <a class="dugme dugme--birincil" href="/asistan/sablon/yeni"><?= ikon('arti', 18) ?><span>Yeni şablon</span></a>
    </header>
    <p class="soluk as__giris">Görevini soru soru oluşturur. Biz yalnızca kalıp veririz; soruları sen belirlersin.</p>
    <p id="as-bildirim" class="as__bildirim" role="status" aria-live="polite"></p>

    <?php foreach ($bolumler as $tur => [$baslik, $aciklama]): ?>
        <?php $grup = array_values(array_filter($sablonlar, fn(array $s) => $s['tur'] === $tur)); ?>
        <section class="as__bolum" aria-labelledby="as-baslik-<?= e($tur) ?>" data-bolum="<?= e($tur) ?>">
            <h2 id="as-baslik-<?= e($tur) ?>" tabindex="-1"><?= e($baslik) ?></h2>
            <p class="soluk"><?= e($aciklama) ?></p>
            <ul class="as__liste">
                <?php foreach ($grup as $s): ?>
                    <?= Gorunum::parca('asistan-karti', ['s' => $s, 'tz' => $tz]) ?>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</div>
<noscript><p class="bildirim bildirim--hata">Bu sayfanın düğmeleri JavaScript gerektirir.</p></noscript>
