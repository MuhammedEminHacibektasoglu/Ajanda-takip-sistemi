<?php
// Takvim sayfası kabuğu. Beklenen: $sayfaVerisi. Çizim public/assets/js/takvim*.js dosyalarındadır.
$gorunumler = ['gun' => 'Gün', 'hafta' => 'Hafta', 'ay' => 'Ay', 'yil' => 'Yıl'];
?>
<div class="tk" id="takvim-sayfasi">
    <aside class="tk__yan" id="tk-yan" aria-label="Mini takvim ve liste süzgeci">
        <div class="tk__yan-ust">
            <h2 class="tk__yan-baslik">Takvim</h2>
            <button type="button" class="ikon-dugme" id="tk-yan-kapat" aria-label="Kenar çubuğunu kapat"><?= ikon('kapat', 24) ?></button>
        </div>
        <div id="tk-mini"></div>
        <div id="tk-suzgec"></div>
    </aside>
    <div class="tk__ortu" id="tk-yan-ortu" hidden></div>

    <section class="tk__ana" id="tk-ana" aria-label="Takvim">
        <header class="tk__ust">
            <button type="button" class="ikon-dugme tk__yan-ac" id="tk-yan-ac" aria-label="Mini takvim ve listeler" aria-expanded="false" aria-controls="tk-yan"><?= ikon('takvim', 24) ?></button>
            <h1 class="tk__baslik" id="tk-baslik" tabindex="-1" aria-live="polite"></h1>
            <div class="tk__arac">
                <button type="button" class="ikon-dugme" id="tk-onceki" aria-label="Önceki"><?= ikon('ok-sol', 24) ?></button>
                <button type="button" class="dugme dugme--ikincil" id="tk-bugun">Bugün</button>
                <button type="button" class="ikon-dugme" id="tk-sonraki" aria-label="Sonraki"><?= ikon('ok-sag', 24) ?></button>
            </div>
            <div class="segment" role="group" aria-label="Görünüm" id="tk-gorunum">
                <?php foreach ($gorunumler as $kod => $ad): ?>
                    <button type="button" class="segment__dugme" data-gorunum="<?= e($kod) ?>" aria-pressed="false"><?= e($ad) ?></button>
                <?php endforeach; ?>
            </div>
            <button type="button" class="dugme dugme--birincil tk__ekle" id="tk-ekle" aria-haspopup="dialog">
                <?= ikon('arti', 18) ?><span>Görev ekle</span>
            </button>
        </header>
        <p class="gorsel-gizli" id="tk-kisayol-ipucu">Kısayollar: T bugün, G gün, H hafta, A ay, Y yıl görünümü.</p>
        <p id="tk-bildirim" class="tk__bildirim" role="status" aria-live="polite"></p>
        <p id="tk-uyari" class="tk__bildirim tk__bildirim--uyari" role="status" hidden></p>
        <div id="tk-govde" class="tk__govde"></div>
    </section>
</div>
<?= Gorunum::parca('not-paneli') ?>
<script type="application/json" id="sayfa-verisi"><?= jsonGom($sayfaVerisi) ?></script>
