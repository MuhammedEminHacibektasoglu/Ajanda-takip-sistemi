<?php
// Tamamlananlar ve Çöp kutusu. Beklenen: $baslik, $mod ('tamamlananlar' | 'cop'), $sayfaVerisi. Çizim koleksiyon.js'tedir.
?>
<div class="gorev-duzen">
<?= Gorunum::parca('menu-notlar', ['menuListeleri' => $menuListeleri, 'kimlik' => $kimlik]) ?>
<div class="nsayfa" id="koleksiyon-sayfasi" data-mod="<?= e($mod) ?>">
    <header class="nsayfa__ust">
        <h1 class="sayfa-baslik" id="sayfa-baslik" tabindex="-1"><?= e($baslik) ?></h1>
        <a class="dugme dugme--ikincil" href="/yeni-gorev"><?= ikon('arti', 18) ?><span>Yeni görev</span></a>
    </header>
    <p class="soluk" id="koleksiyon-aciklama">
        <?= $mod === 'cop'
            ? 'Çöpe atılan görevler burada durur. Geri alabilir ya da kalıcı olarak silebilirsiniz.'
            : 'Tüm listelerde tamamladığınız görevler. Kutuyu kaldırırsanız görev kendi listesine döner.' ?>
    </p>
    <?php if (!empty($sayfaVerisi['kirpildi'])): ?>
        <p class="soluk" id="kirpildi-uyari" role="note">İlk <?= (int) Not::LISTE_SINIRI ?> görev gösteriliyor; daha fazlası var.</p>
    <?php endif; ?>
    <p id="notlar-bildirim" class="nsayfa__bildirim" role="status" aria-live="polite"></p>
    <div id="notlar-govde"></div>
</div>
</div>
<?php if ($mod === 'tamamlananlar'): ?><?= Gorunum::parca('not-paneli') ?><?php endif; ?>
<script type="application/json" id="sayfa-verisi"><?= jsonGom($sayfaVerisi) ?></script>
