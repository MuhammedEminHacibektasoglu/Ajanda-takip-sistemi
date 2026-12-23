<?php
// Görev sayfalarının sol alt sütunu: Listeler kartı (renkli simge + ad + açık not sayısı + "…", başlıkta "Liste ekle"),
// Etiketler kartı (içini menu.js çizer), ardından Tamamlananlar ve Çöp kutusu. 900px altında sütun, sayfa başlığındaki
// "Listeler" düğmesiyle açılan çekmecedir (popover). Etkileşim public/assets/js/menu.js'tedir.
// Kendi işlev kapsamında çalışır: döngü değişkenleri sayfanın değişkenlerini ezmesin.
// Beklenen: $menuListeleri (Liste::hepsi), $kimlik ('liste-<id>' | 'etiket-<id>' | 'tamamlananlar' | 'cop')
(function (array $listeler, string $secili): void {
?>
<nav class="gorev-sutun" id="gorev-sutun" aria-label="Görev listeleri">
    <button type="button" class="ikon-dugme gorev-sutun__kapat" popovertarget="gorev-sutun" popovertargetaction="hide" aria-label="Listeleri kapat"><?= ikon('kapat', 24) ?></button>
    <section class="gorev-kart gorev-kart--listeler" aria-labelledby="listeler-baslik">
        <div class="gorev-kart__ust">
            <h2 class="gorev-kart__baslik" id="listeler-baslik">Listeler</h2>
            <button type="button" class="ikon-dugme" id="liste-ekle" aria-label="Liste ekle" title="Liste ekle"><?= ikon('arti') ?></button>
        </div>
        <div id="menu-listeler" class="menu__listeler">
        <?php foreach ($listeler as $l): ?>
        <div class="menu__liste">
            <a class="menu__oge" href="/gorevler/<?= (int) $l['id'] ?>" data-liste-id="<?= (int) $l['id'] ?>"
               <?= $secili === 'liste-' . $l['id'] ? 'aria-current="page"' : '' ?> title="<?= e($l['ad']) ?>">
                <span class="liste-kutu" data-renk="<?= e($l['renk']) ?>"><?= ikon($l['ikon'], 16) ?></span>
                <span class="menu__ad"><?= e($l['ad']) ?></span>
                <span class="menu__sayi" data-liste-sayi="<?= (int) $l['id'] ?>"><?= (int) $l['acik_sayi'] ?><span class="gorsel-gizli"> açık görev</span></span>
            </a>
            <button type="button" class="menu__daha" data-liste-daha="<?= (int) $l['id'] ?>" aria-haspopup="menu" aria-expanded="false"
                    aria-label="<?= e($l['ad']) ?> listesi işlemleri"><?= ikon('uc-nokta', 20) ?></button>
        </div>
        <?php endforeach; ?>
        </div>
    </section>
    <section class="gorev-kart" id="etiket-kart" aria-labelledby="etiketler-baslik"
             data-secili="<?= str_starts_with($secili, 'etiket-') ? (int) substr($secili, 7) : '' ?>">
        <div class="gorev-kart__ust"><h2 class="gorev-kart__baslik" id="etiketler-baslik">Etiketler</h2></div>
        <ul id="menu-etiketler" class="menu__etiketler"></ul>
    </section>
    <a class="menu__oge" href="/gorevler/tamamlananlar" <?= $secili === 'tamamlananlar' ? 'aria-current="page"' : '' ?>><?= ikon('tamamlandi') ?><span>Tamamlananlar</span></a>
    <a class="menu__oge" href="/gorevler/cop" <?= $secili === 'cop' ? 'aria-current="page"' : '' ?>><?= ikon('cop') ?><span>Çöp kutusu</span></a>
</nav>
<?php })($menuListeleri, $kimlik);
