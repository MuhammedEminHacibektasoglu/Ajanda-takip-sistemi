<?php
// Tamamlananlar ve Çöp kutusu. Beklenen: $baslik, $mod ('tamamlananlar' | 'cop'), $sayfaVerisi. Çizim koleksiyon.js'tedir.
?>
<div class="nsayfa" id="koleksiyon-sayfasi" data-mod="<?= e($mod) ?>">
    <header class="nsayfa__ust">
        <h1 class="sayfa-baslik" id="sayfa-baslik" tabindex="-1"><?= e($baslik) ?></h1>
    </header>
    <p class="soluk" id="koleksiyon-aciklama">
        <?= $mod === 'cop'
            ? 'Çöpe atılan notlar burada durur. Geri alabilir ya da kalıcı olarak silebilirsiniz.'
            : 'Tüm listelerde tamamladığınız notlar. Kutuyu kaldırırsanız not kendi listesine döner.' ?>
    </p>
    <p id="notlar-bildirim" class="nsayfa__bildirim" role="status" aria-live="polite"></p>
    <div id="notlar-govde"></div>
</div>
<?php if ($mod === 'tamamlananlar'): ?><?= Gorunum::parca('not-paneli') ?><?php endif; ?>
<script type="application/json" id="sayfa-verisi"><?= jsonGom($sayfaVerisi) ?></script>
