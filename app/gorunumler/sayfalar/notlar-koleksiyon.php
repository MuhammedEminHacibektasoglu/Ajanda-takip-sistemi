<?php
// Tamamlananlar ve Çöp kutusu. Beklenen: $baslik, $mod ('tamamlananlar' | 'cop'), $sayfaVerisi. Çizim koleksiyon.js'tedir.
?>
<div class="gorev-duzen">
<?= Gorunum::parca('menu-notlar', ['menuListeleri' => $menuListeleri, 'kimlik' => $kimlik]) ?>
<div class="nsayfa" id="koleksiyon-sayfasi" data-mod="<?= e($mod) ?>">
    <header class="nsayfa__ust">
        <h1 class="sayfa-baslik" id="sayfa-baslik" tabindex="-1"><?= e($baslik) ?></h1>
        <div class="nsayfa__eylemler">
            <button type="button" class="dugme dugme--ikincil gorev-sutun-ac" id="gorev-sutun-ac" popovertarget="gorev-sutun" aria-expanded="false" aria-controls="gorev-sutun" hidden><?= ikon('gorunum-liste', 18) ?><span>Listeler</span></button>
            <a class="dugme dugme--ikincil" href="/yeni-gorev"><?= ikon('arti', 18) ?><span>Yeni görev</span></a>
        </div>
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
<?= Gorunum::parca('not-paneli', $mod === 'cop' ? ['bosMetin' => 'Çöp kutusundaki görevlerin ayrıntısı açılmaz. Düzenlemek için önce geri alın.'] : []) ?>
<script type="application/json" id="sayfa-verisi"><?= jsonGom($sayfaVerisi) ?></script>
