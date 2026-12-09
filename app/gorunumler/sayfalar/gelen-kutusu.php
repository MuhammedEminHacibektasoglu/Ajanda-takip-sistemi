<?php
// Gelen Kutusu kabuğu. Beklenen: $sayfaVerisi {veri, turler}. Çizim public/assets/js/gelen-kutusu.js'tedir.
$gorunumler = ['gun' => 'Gün', 'hafta' => 'Hafta'];
?>
<div class="gk" id="gelen-kutusu">
    <header class="gk__ust">
        <h1 class="gk__baslik" id="gk-baslik" tabindex="-1">Gelen Kutusu</h1>
        <div class="gk__arac">
            <button type="button" class="ikon-dugme" id="gk-onceki" aria-label="Önceki"><?= ikon('ok-sol', 24) ?></button>
            <button type="button" class="dugme dugme--ikincil" id="gk-bugun">Bugün</button>
            <button type="button" class="ikon-dugme" id="gk-sonraki" aria-label="Sonraki"><?= ikon('ok-sag', 24) ?></button>
        </div>
        <div class="segment" role="group" aria-label="Görünüm" id="gk-gorunum">
            <?php foreach ($gorunumler as $kod => $ad): ?>
                <button type="button" class="segment__dugme" data-gorunum="<?= e($kod) ?>" aria-pressed="false"><?= e($ad) ?></button>
            <?php endforeach; ?>
        </div>
    </header>
    <p class="gk__aralik soluk" id="gk-aralik"></p>

    <?= Gorunum::parca('gelen-kutusu-sorular', ['bekleyenler' => $bekleyenler ?? []]) ?>

    <p id="gk-bildirim" class="gk__bildirim" role="status" aria-live="polite"></p>
    <div id="gk-govde" class="gk__govde"></div>
</div>
<?= Gorunum::parca('not-paneli') ?>
<script type="application/json" id="sayfa-verisi"><?= jsonGom($sayfaVerisi) ?></script>
